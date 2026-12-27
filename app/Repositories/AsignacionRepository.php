<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\{Database, HttpException};

final class AsignacionRepository
{
    private const BASE = "SELECT a.*,
        e.nombres || ' ' || e.apellidos AS estudiante, e.cedula, e.correo_institucional,
        c.id AS carrera_id, c.nombre AS carrera, f.nombre AS facultad,
        em.nombre AS empresa, em.direccion AS empresa_direccion, ci.nombre AS ciudad,
        pe.nombre AS periodo, mo.nombre AS modalidad,
        TRIM(ta.titulo || ' ' || ta.nombres || ' ' || ta.apellidos) AS tutor_academico, ta.facultad_id AS tutor_facultad_id,
        te.nombres || ' ' || te.apellidos AS tutor_empresarial, te.cargo AS tutor_cargo,
        COALESCE((SELECT SUM(rh.horas) FROM registros_horas rh WHERE rh.asignacion_id = a.id AND rh.estado = 'Aprobado'), 0) AS horas_completadas
        FROM asignaciones a
        JOIN estudiantes e ON e.id = a.estudiante_id
        JOIN carreras c ON c.id = e.carrera_id
        JOIN facultades f ON f.id = c.facultad_id
        JOIN empresas em ON em.id = a.empresa_id
        JOIN ciudades ci ON ci.id = em.ciudad_id
        JOIN periodos_academicos pe ON pe.id = a.periodo_id
        JOIN modalidades mo ON mo.id = a.modalidad_id
        JOIN tutores_academicos ta ON ta.id = a.tutor_academico_id
        JOIN tutores_empresariales te ON te.id = a.tutor_empresarial_id";

    private readonly \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    public function listar(array $f): array
    {
        $where = ['1=1'];
        $p = [];
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $where[] = "(e.cedula ILIKE :q OR (e.nombres || ' ' || e.apellidos) ILIKE :q OR em.nombre ILIKE :q OR (ta.nombres || ' ' || ta.apellidos) ILIKE :q)";
            $p['q'] = "%$q%";
        }
        if (($est = trim((string) ($f['estado'] ?? ''))) !== '') {
            $where[] = 'a.estado = :estado';
            $p['estado'] = $est;
        }
        foreach (['empresaId' => 'a.empresa_id', 'carreraId' => 'c.id', 'periodoId' => 'a.periodo_id'] as $campo => $col) {
            if (($val = filter_var($f[$campo] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) !== false) {
                $where[] = "$col = :$campo";
                $p[$campo] = $val;
            }
        }
        if (!empty($f['activas'])) {
            $where[] = "a.estado IN ('Pendiente','En Progreso')";
        }

        $s = $this->db->prepare(self::BASE . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY a.created_at DESC, a.id DESC');
        $s->execute($p);
        $rows = array_map([self::class, 'salida'], $s->fetchAll());

        $tot = $this->db->query("SELECT
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE estado = 'Pendiente') AS pendientes,
            COUNT(*) FILTER (WHERE estado = 'En Progreso') AS en_progreso,
            COUNT(*) FILTER (WHERE estado = 'Completada') AS completadas,
            COUNT(*) FILTER (WHERE estado = 'Cancelada') AS canceladas
            FROM asignaciones")->fetch();

        return [
            'data' => $rows,
            'meta' => [
                'total' => (int) $tot['total'],
                'pendientes' => (int) $tot['pendientes'],
                'enProgreso' => (int) $tot['en_progreso'],
                'completadas' => (int) $tot['completadas'],
                'canceladas' => (int) $tot['canceladas'],
            ],
        ];
    }

    public function buscar(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE a.id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? self::salida($r) : null;
    }

    public function crear(array $d): int
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("SELECT estado,
                (NOT observado AND NOT EXISTS (
                  SELECT 1 FROM requisitos_habilitantes rh
                  WHERE rh.activo AND rh.obligatorio
                    AND NOT EXISTS (
                      SELECT 1 FROM estudiante_requisitos er
                      WHERE er.estudiante_id = estudiantes.id AND er.requisito_id = rh.id AND er.cumplido
                    )
                )) AS habilitado
                FROM estudiantes WHERE id = ? FOR UPDATE");
            $st->execute([$d['estudiante_id']]);
            $est = $st->fetch();
            if (!$est) throw new HttpException(404, 'Estudiante no encontrado');
            if ($est['estado'] !== 'Activo' || !$est['habilitado']) {
                throw new HttpException(422, 'El estudiante debe estar activo y con requisitos habilitados para ser asignado');
            }

            $em = $this->db->prepare('SELECT e.activa, ec.permite_asignacion FROM empresas e JOIN estados_convenio ec ON ec.id = e.estado_convenio_id WHERE e.id = ?');
            $em->execute([$d['empresa_id']]);
            $emp = $em->fetch();
            if (!$emp || !$emp['activa'] || !$emp['permite_asignacion']) {
                throw new HttpException(422, 'La empresa seleccionada no está activa o no tiene convenio vigente para asignar');
            }

            $ta = $this->db->prepare("SELECT activo, cupo_maximo, (SELECT COUNT(*) FROM asignaciones WHERE tutor_academico_id = tutores_academicos.id AND estado IN ('Pendiente','En Progreso')) AS usados FROM tutores_academicos WHERE id = ?");
            $ta->execute([$d['tutor_academico_id']]);
            $tutorAc = $ta->fetch();
            if (!$tutorAc || !$tutorAc['activo']) throw new HttpException(422, 'Tutor académico inactivo o inexistente');
            if ((int) $tutorAc['usados'] >= (int) $tutorAc['cupo_maximo']) {
                throw new HttpException(422, 'El tutor académico alcanzó su cupo máximo de estudiantes');
            }

            $te = $this->db->prepare('SELECT activo, empresa_id FROM tutores_empresariales WHERE id = ?');
            $te->execute([$d['tutor_empresarial_id']]);
            $tutorEm = $te->fetch();
            if (!$tutorEm || !$tutorEm['activo'] || (int) $tutorEm['empresa_id'] !== $d['empresa_id']) {
                throw new HttpException(422, 'El tutor empresarial debe pertenecer a la empresa seleccionada');
            }

            $cols = array_keys($d);
            $s = $this->db->prepare(sprintf('INSERT INTO asignaciones (%s) VALUES (%s) RETURNING id', implode(',', $cols), ':' . implode(',:', $cols)));
            $s->execute($d);
            $id = (int) $s->fetchColumn();

            if (!empty($d['postulacion_id'])) {
                $this->db->prepare("UPDATE postulaciones SET estado = 'Aprobada', updated_at = now() WHERE id = ? AND estado = 'Pendiente'")->execute([$d['postulacion_id']]);
            }

            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function actualizar(int $id, array $d): void
    {
        $te = $this->db->prepare('SELECT activo, empresa_id FROM tutores_empresariales WHERE id = ?');
        $te->execute([$d['tutor_empresarial_id']]);
        $tutorEm = $te->fetch();
        if (!$tutorEm || !$tutorEm['activo'] || (int) $tutorEm['empresa_id'] !== $d['empresa_id']) {
            throw new HttpException(422, 'El tutor empresarial debe pertenecer a la empresa seleccionada');
        }

        $set = implode(',', array_map(fn($c) => "$c = :$c", array_keys($d)));
        $this->db->prepare("UPDATE asignaciones SET $set, updated_at = now() WHERE id = :id")->execute($d + ['id' => $id]);
    }

    public function registrarAvance(int $id, float $horas, string $actividad, string $observacion, ?string $nuevoEstado): void
    {
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare('SELECT horas_requeridas, estado FROM asignaciones WHERE id = ? FOR UPDATE');
            $s->execute([$id]);
            $asig = $s->fetch();
            if (!$asig) throw new HttpException(404, 'Asignación no encontrada');
            if ($asig['estado'] === 'Cancelada') throw new HttpException(422, 'No se puede registrar avance en una práctica cancelada');

            if ($horas > 0) {
                $this->db->prepare("INSERT INTO registros_horas (asignacion_id, horas, actividad, estado, observacion) VALUES (?, ?, ?, 'Aprobado', ?)")
                    ->execute([$id, $horas, $actividad ?: 'Registro de horas validadas', $observacion]);
            }

            $sum = $this->db->prepare("SELECT COALESCE(SUM(horas), 0) FROM registros_horas WHERE asignacion_id = ? AND estado = 'Aprobado'");
            $sum->execute([$id]);
            $totHoras = (float) $sum->fetchColumn();

            $estadoFinal = $nuevoEstado ?: ($totHoras >= (int) $asig['horas_requeridas'] ? 'Completada' : ($totHoras > 0 ? 'En Progreso' : $asig['estado']));
            $obsSql = $observacion !== '' ? ", observaciones = TRIM(CONCAT_WS(E'\\n', NULLIF(observaciones, ''), :obs))" : '';
            $p = ['est' => $estadoFinal, 'id' => $id];
            if ($observacion !== '') $p['obs'] = $observacion;

            $this->db->prepare("UPDATE asignaciones SET estado = :est $obsSql, updated_at = now() WHERE id = :id")->execute($p);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private static function salida(array $r): array
    {
        $req = (int) $r['horas_requeridas'];
        $comp = round((float) $r['horas_completadas'], 2);
        $pct = $req > 0 ? min(100, (int) round($comp * 100 / $req)) : 0;
        return [
            'id' => (int) $r['id'],
            'estudianteId' => (int) $r['estudiante_id'],
            'estudiante' => $r['estudiante'],
            'cedula' => $r['cedula'],
            'correoInstitucional' => $r['correo_institucional'],
            'carreraId' => (int) $r['carrera_id'],
            'carrera' => $r['carrera'],
            'facultad' => $r['facultad'],
            'empresaId' => (int) $r['empresa_id'],
            'empresa' => $r['empresa'],
            'sucursal' => trim($r['empresa_direccion'] . ' (' . $r['ciudad'] . ')'),
            'periodoId' => (int) $r['periodo_id'],
            'periodo' => $r['periodo'],
            'modalidadId' => (int) $r['modalidad_id'],
            'modalidad' => $r['modalidad'],
            'tutorAcademicoId' => (int) $r['tutor_academico_id'],
            'tutorAcademico' => $r['tutor_academico'],
            'tutorEmpresarialId' => (int) $r['tutor_empresarial_id'],
            'tutorEmpresarial' => $r['tutor_empresarial'],
            'tutorCargo' => $r['tutor_cargo'],
            'fechaInicio' => $r['fecha_inicio'],
            'fechaFin' => $r['fecha_fin'],
            'horasRequeridas' => $req,
            'horasCompletadas' => $comp,
            'porcentaje' => $pct,
            'observaciones' => $r['observaciones'],
            'estado' => $r['estado'],
        ];
    }
}
