<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;
use App\Models\Estudiante;

final class EstudianteRepository
{
    private const DERIVADOS = [
        'carrera' => 'carrera', 'facultad' => 'facultad', 'ciudad' => 'ciudad',
        'empresaPreferencia' => 'empresa_preferencia', 'estadoRequisitos' => 'estado_requisitos',
        'estado' => 'estado',
    ];
    private const BOOLS = ['reqMatricula', 'reqCreditos', 'reqSeguro', 'reqImpedimento', 'observado'];
    private const INTS = ['semestre', 'creditosAprobados', 'ciudadId', 'carreraId', 'empresaPreferenciaId'];

    private const BASE = "(SELECT e.*, c.nombre AS carrera, f.nombre AS facultad, ci.nombre AS ciudad, em.nombre AS empresa_preferencia,
        CASE WHEN e.observado THEN 'Observado'
             WHEN e.req_matricula AND e.req_creditos AND e.req_seguro AND e.req_impedimento THEN 'Habilitado'
             ELSE 'Pendiente' END AS estado_requisitos
        FROM estudiantes e
        JOIN carreras c ON c.id = e.carrera_id
        JOIN facultades f ON f.id = c.facultad_id
        JOIN ciudades ci ON ci.id = e.ciudad_id
        LEFT JOIN empresas em ON em.id = e.empresa_preferencia_id) t";

    private readonly \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    public function listar(array $f): array
    {
        $where = ['1=1']; $p = [];
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $where[] = "(cedula ILIKE :q OR correo_institucional ILIKE :q OR (nombres || ' ' || apellidos) ILIKE :q)";
            $p['q'] = "%$q%";
        }
        foreach (['carreraId' => 'carrera_id', 'semestre' => 'semestre', 'estado' => 'estado', 'estadoRequisitos' => 'estado_requisitos'] as $campo => $col) {
            if (($f[$campo] ?? '') !== '') { $where[] = "$col = :$col"; $p[$col] = $f[$campo]; }
        }
        $w = implode(' AND ', $where);
        $page = max(1, (int) ($f['page'] ?? 1));
        $per = min(100, max(1, (int) ($f['perPage'] ?? 10)));

        $c = $this->db->prepare('SELECT COUNT(*) FROM ' . self::BASE . " WHERE $w");
        $c->execute($p);
        $total = (int) $c->fetchColumn();

        $s = $this->db->prepare('SELECT * FROM ' . self::BASE . " WHERE $w ORDER BY apellidos, nombres LIMIT $per OFFSET " . ($page - 1) * $per);
        $s->execute($p);
        return [
            'data' => array_map([self::class, 'salida'], $s->fetchAll()),
            'meta' => ['total' => $total, 'page' => $page, 'perPage' => $per],
        ];
    }

    public function buscar(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM ' . self::BASE . ' WHERE id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? self::salida($r) : null;
    }

    public function crear(array $d): int
    {
        $cols = array_keys($d);
        $s = $this->db->prepare(sprintf(
            'INSERT INTO estudiantes (%s) VALUES (%s) RETURNING id', implode(',', $cols), ':' . implode(',:', $cols)));
        $s->execute($d);
        return (int) $s->fetchColumn();
    }

    public function actualizar(int $id, array $d): void
    {
        $set = implode(',', array_map(fn($c) => "$c = :$c", array_keys($d)));
        $this->db->prepare("UPDATE estudiantes SET $set, updated_at = now() WHERE id = :id")->execute($d + ['id' => $id]);
    }

    /** Baja lógica: conserva el historial de postulaciones/asignaciones. */
    public function desactivar(int $id): void
    {
        $this->db->prepare("UPDATE estudiantes SET estado = 'Inactivo', updated_at = now() WHERE id = ?")->execute([$id]);
    }

    private static function salida(array $r): array
    {
        $o = ['id' => (int) $r['id']];
        foreach (Estudiante::CAMPOS as $campo => $col) {
            $v = $r[$col];
            $o[$campo] = in_array($campo, self::BOOLS, true) ? (bool) $v
                : (in_array($campo, self::INTS, true) && $v !== null ? (int) $v : $v);
        }
        foreach (self::DERIVADOS as $campo => $col) $o[$campo] = $r[$col];
        return $o;
    }
}
