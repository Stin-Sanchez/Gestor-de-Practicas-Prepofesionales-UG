<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\{Database, HttpException};

final class PostulacionRepository
{
    private const BASE = "SELECT p.*, v.cargo, v.ubicacion,
        a.nombre AS area,
        mo.nombre AS modalidad,
        t.nombres || ' ' || t.apellidos AS tutor_empresarial,
        em.nombre AS empresa,
        e.nombres || ' ' || e.apellidos AS estudiante, e.cedula, c.nombre AS carrera
        FROM postulaciones p
        JOIN vacantes v ON v.id = p.vacante_id
        JOIN areas a ON a.id = v.area_id
        JOIN modalidades mo ON mo.id = v.modalidad_id
        JOIN tutores_empresariales t ON t.id = v.tutor_empresarial_id
        JOIN empresas em ON em.id = v.empresa_id
        JOIN estudiantes e ON e.id = p.estudiante_id
        JOIN carreras c ON c.id = e.carrera_id";

    private readonly \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    public function listar(array $f): array
    {
        $where = ['1=1'];
        $p = [];
        if (($estId = filter_var($f['estudianteId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) !== false) {
            $where[] = 'p.estudiante_id = :est_id';
            $p['est_id'] = $estId;
        }
        $w = implode(' AND ', $where);
        $s = $this->db->prepare(self::BASE . " WHERE $w ORDER BY p.created_at DESC, p.id DESC");
        $s->execute($p);
        $rows = array_map([self::class, 'salida'], $s->fetchAll());

        $activas = count(array_filter($rows, fn($r) => in_array($r['estado'], ['Pendiente', 'Aprobada'], true)));
        $aprobadas = count(array_filter($rows, fn($r) => $r['estado'] === 'Aprobada'));

        return [
            'data' => $rows,
            'meta' => ['total' => count($rows), 'activas' => $activas, 'aprobadas' => $aprobadas],
        ];
    }

    public function buscar(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE p.id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? self::salida($r) : null;
    }

    public function crear(array $d, callable $guardarArchivo): int
    {
        $rutaRel = null;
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
                throw new HttpException(422, 'El estudiante debe estar activo y con todos sus requisitos habilitados para postular');
            }

            $vc = $this->db->prepare('SELECT activa, cupos, fecha_limite FROM vacantes WHERE id = ? FOR UPDATE');
            $vc->execute([$d['vacante_id']]);
            $vac = $vc->fetch();
            if (!$vac) throw new HttpException(404, 'Vacante no encontrada');
            if (!$vac['activa'] || (int) $vac['cupos'] < 1 || $vac['fecha_limite'] < date('Y-m-d')) {
                throw new HttpException(422, 'La vacante ya no está disponible o no tiene cupos');
            }

            $cnt = $this->db->prepare("SELECT COUNT(*) FROM postulaciones WHERE estudiante_id = ? AND estado IN ('Pendiente','Aprobada')");
            $cnt->execute([$d['estudiante_id']]);
            if ((int) $cnt->fetchColumn() >= 3) {
                throw new HttpException(422, 'Has alcanzado el máximo de 3 postulaciones activas simultáneas');
            }

            $rutaRel = $guardarArchivo();
            $ins = $this->db->prepare(
                'INSERT INTO postulaciones (estudiante_id, vacante_id, telefono_contacto, carta_motivacion, cv_nombre, cv_ruta, observacion)
                 VALUES (:estudiante_id, :vacante_id, :telefono_contacto, :carta_motivacion, :cv_nombre, :cv_ruta, :observacion)
                 RETURNING id'
            );
            $ins->execute([
                'estudiante_id' => $d['estudiante_id'],
                'vacante_id' => $d['vacante_id'],
                'telefono_contacto' => $d['telefono_contacto'],
                'carta_motivacion' => $d['carta_motivacion'],
                'cv_nombre' => $d['cv_nombre'],
                'cv_ruta' => $rutaRel,
                'observacion' => 'Postulación registrada y en espera de revisión por la Coordinación de Carrera.',
            ]);
            $id = (int) $ins->fetchColumn();
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($rutaRel !== null) @unlink($this->rutaAbsoluta($rutaRel));
            throw $e;
        }
    }

    public function cancelar(int $id): void
    {
        $s = $this->db->prepare("UPDATE postulaciones SET estado = 'Cancelada', observacion = 'Postulación retirada por el estudiante.', updated_at = now() WHERE id = ? AND estado = 'Pendiente'");
        $s->execute([$id]);
        if ($s->rowCount() === 0) {
            throw new HttpException(422, 'Solo se pueden retirar postulaciones en estado Pendiente');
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
            'estudianteId' => (int) $r['estudiante_id'],
            'estudiante' => $r['estudiante'],
            'cedula' => $r['cedula'],
            'carrera' => $r['carrera'],
            'vacanteId' => (int) $r['vacante_id'],
            'empresa' => $r['empresa'],
            'cargo' => $r['cargo'],
            'area' => $r['area'],
            'ubicacion' => $r['ubicacion'],
            'modalidad' => $r['modalidad'],
            'tutorEmpresarial' => $r['tutor_empresarial'],
            'telefonoContacto' => $r['telefono_contacto'],
            'cartaMotivacion' => $r['carta_motivacion'],
            'cvNombre' => $r['cv_nombre'],
            'tieneCv' => $r['cv_ruta'] !== '',
            'cvRuta' => $r['cv_ruta'],
            'estado' => $r['estado'],
            'observacion' => $r['observacion'],
            'fechaPostulacion' => substr((string) $r['created_at'], 0, 10),
        ];
    }
}
