<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\{Database, HttpException};

final class ReasignacionRepository
{
    private const BASE = "SELECT r.*,
        e.nombres || ' ' || e.apellidos AS estudiante, e.cedula, c.id AS carrera_id, c.nombre AS carrera,
        em_ant.nombre AS empresa_anterior, em_nva.nombre AS empresa_nueva,
        TRIM(ta_ant.titulo || ' ' || ta_ant.nombres || ' ' || ta_ant.apellidos) AS tutor_academico_anterior,
        TRIM(ta_nvo.titulo || ' ' || ta_nvo.nombres || ' ' || ta_nvo.apellidos) AS tutor_academico_nuevo,
        mr.nombre AS motivo_catalogo, dh.nombre AS disposicion_horas,
        ar.nombre AS area_nueva, mo.nombre AS modalidad_nueva
        FROM reasignaciones r
        JOIN asignaciones a ON a.id = r.asignacion_id
        JOIN estudiantes e ON e.id = a.estudiante_id
        JOIN carreras c ON c.id = e.carrera_id
        LEFT JOIN empresas em_ant ON em_ant.id = r.empresa_anterior_id
        LEFT JOIN empresas em_nva ON em_nva.id = r.empresa_nueva_id
        LEFT JOIN tutores_academicos ta_ant ON ta_ant.id = r.tutor_academico_anterior_id
        LEFT JOIN tutores_academicos ta_nvo ON ta_nvo.id = r.tutor_academico_nuevo_id
        LEFT JOIN motivos_reasignacion mr ON mr.id = r.motivo_id
        LEFT JOIN disposiciones_horas dh ON dh.id = r.disposicion_horas_id
        LEFT JOIN areas ar ON ar.id = r.area_nueva_id
        LEFT JOIN modalidades mo ON mo.id = r.modalidad_nueva_id";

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
            $where[] = "(e.cedula ILIKE :q OR (e.nombres || ' ' || e.apellidos) ILIKE :q OR r.detalle_motivo ILIKE :q)";
            $p['q'] = "%$q%";
        }
        foreach (['tipoCambio' => 'r.tipo_cambio', 'estado' => 'r.estado'] as $k => $col) {
            if (($v = trim((string) ($f[$k] ?? ''))) !== '') {
                $where[] = "$col = :$k";
                $p[$k] = $v;
            }
        }
        if (($cid = filter_var($f['carreraId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) !== false) {
            $where[] = 'c.id = :cid';
            $p['cid'] = $cid;
        }

        $s = $this->db->prepare(self::BASE . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY r.created_at DESC, r.id DESC');
        $s->execute($p);
        $rows = array_map([self::class, 'salida'], $s->fetchAll());

        $tot = $this->db->query("SELECT
            COUNT(*) FILTER (WHERE estado = 'Pendiente') AS pendientes,
            COUNT(*) FILTER (WHERE tipo_cambio = 'empresa') AS empresa,
            COUNT(*) FILTER (WHERE tipo_cambio = 'tutor') AS tutor,
            COUNT(*) FILTER (WHERE tipo_cambio = 'cancelacion') AS cancelacion
            FROM reasignaciones")->fetch();

        return [
            'data' => $rows,
            'meta' => [
                'pendientes' => (int) $tot['pendientes'],
                'empresa' => (int) $tot['empresa'],
                'tutor' => (int) $tot['tutor'],
                'cancelacion' => (int) $tot['cancelacion'],
            ],
        ];
    }

    public function buscar(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE r.id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? self::salida($r) : null;
    }

    public function crear(array $d, callable $guardarEvidencia): int
    {
        $rutaRel = null;
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare("SELECT empresa_id, tutor_academico_id, tutor_empresarial_id, estado FROM asignaciones WHERE id = ? FOR UPDATE");
            $s->execute([$d['asignacion_id']]);
            $asig = $s->fetch();
            if (!$asig) throw new HttpException(404, 'Asignación no encontrada');
            if (!in_array($asig['estado'], ['Pendiente', 'En Progreso'], true)) {
                throw new HttpException(422, 'Solo se pueden solicitar cambios sobre prácticas activas o pendientes');
            }

            $rutaRel = $guardarEvidencia();
            $datos = $d + [
                'empresa_anterior_id' => $asig['empresa_id'],
                'tutor_academico_anterior_id' => $asig['tutor_academico_id'],
                'tutor_empresarial_anterior_id' => $asig['tutor_empresarial_id'],
                'evidencia_ruta' => $rutaRel,
            ];
            $cols = array_keys($datos);
            $ins = $this->db->prepare(sprintf('INSERT INTO reasignaciones (%s) VALUES (%s) RETURNING id', implode(',', $cols), ':' . implode(',:', $cols)));
            $ins->execute($datos);
            $id = (int) $ins->fetchColumn();
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($rutaRel !== null) @unlink($this->rutaAbsoluta($rutaRel));
            throw $e;
        }
    }

    public function resolver(int $id, string $estado, string $observacion): void
    {
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare('SELECT * FROM reasignaciones WHERE id = ? FOR UPDATE');
            $s->execute([$id]);
            $r = $s->fetch();
            if (!$r) throw new HttpException(404, 'Solicitud no encontrada');
            if ($r['estado'] !== 'Pendiente') throw new HttpException(422, 'Esta solicitud ya fue resuelta');

            if ($estado === 'Aprobado') {
                if ($r['tipo_cambio'] === 'empresa') {
                    $this->db->prepare('UPDATE asignaciones SET empresa_id = COALESCE(:emp, empresa_id), modalidad_id = COALESCE(:mod, modalidad_id), tutor_empresarial_id = COALESCE(:te, tutor_empresarial_id), updated_at = now() WHERE id = :aid')
                        ->execute(['emp' => $r['empresa_nueva_id'], 'mod' => $r['modalidad_nueva_id'], 'te' => $r['tutor_empresarial_nuevo_id'], 'aid' => $r['asignacion_id']]);
                } elseif ($r['tipo_cambio'] === 'tutor') {
                    $this->db->prepare('UPDATE asignaciones SET tutor_academico_id = COALESCE(:ta, tutor_academico_id), updated_at = now() WHERE id = :aid')
                        ->execute(['ta' => $r['tutor_academico_nuevo_id'], 'aid' => $r['asignacion_id']]);
                } elseif ($r['tipo_cambio'] === 'cancelacion') {
                    $this->db->prepare("UPDATE asignaciones SET estado = 'Cancelada', updated_at = now() WHERE id = ?")->execute([$r['asignacion_id']]);
                }
            }

            $this->db->prepare('UPDATE reasignaciones SET estado = ?, observacion_revision = ?, updated_at = now() WHERE id = ?')
                ->execute([$estado, $observacion, $id]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function rutaAbsoluta(string $nombre): string
    {
        return dirname(__DIR__, 2) . '/storage/uploads/' . basename($nombre);
    }

    private static function salida(array $r): array
    {
        return [
            'id' => (int) $r['id'],
            'asignacionId' => (int) $r['asignacion_id'],
            'estudiante' => $r['estudiante'],
            'cedula' => $r['cedula'],
            'carrera' => $r['carrera'],
            'tipoCambio' => $r['tipo_cambio'],
            'motivoCatalogo' => $r['motivo_catalogo'],
            'disposicionHoras' => $r['disposicion_horas'],
            'empresaAnterior' => $r['empresa_anterior'],
            'empresaNueva' => $r['empresa_nueva'],
            'tutorAcademicoAnterior' => $r['tutor_academico_anterior'],
            'tutorAcademicoNuevo' => $r['tutor_academico_nuevo'],
            'areaNueva' => $r['area_nueva'],
            'modalidadNueva' => $r['modalidad_nueva'],
            'detalleMotivo' => $r['detalle_motivo'],
            'evidenciaNombre' => $r['evidencia_nombre'],
            'tieneEvidencia' => $r['evidencia_ruta'] !== '',
            'evidenciaRuta' => $r['evidencia_ruta'],
            'estado' => $r['estado'],
            'observacionRevision' => $r['observacion_revision'],
            'fecha' => substr((string) $r['created_at'], 0, 16),
        ];
    }
}
