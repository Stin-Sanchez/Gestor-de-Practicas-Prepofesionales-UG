<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;
use App\Models\Estudiante;

final class EstudianteRepository
{
    private const DERIVADOS = [
        'genero' => 'genero',
        'ciudad' => 'ciudad',
        'carrera' => 'carrera',
        'facultad' => 'facultad',
        'nivel' => 'nivel',
        'nivelNumero' => 'nivel_numero',
        'jornada' => 'jornada',
        'empresaPreferencia' => 'empresa_preferencia',
        'estadoRequisitos' => 'estado_requisitos',
        'estado' => 'estado',
    ];
    private const INTS = ['generoId', 'ciudadId', 'carreraId', 'nivelId', 'jornadaId', 'creditosAprobados', 'empresaPreferenciaId', 'nivelNumero'];

    private const BASE = "(SELECT e.*,
        g.nombre AS genero,
        ci.nombre AS ciudad,
        c.nombre AS carrera,
        f.nombre AS facultad,
        n.nombre AS nivel,
        n.numero AS nivel_numero,
        j.nombre AS jornada,
        em.nombre AS empresa_preferencia,
        CASE
          WHEN e.observado THEN 'Observado'
          WHEN NOT EXISTS (
            SELECT 1 FROM requisitos_habilitantes rh
            WHERE rh.activo AND rh.obligatorio
              AND NOT EXISTS (
                SELECT 1 FROM estudiante_requisitos er
                WHERE er.estudiante_id = e.id AND er.requisito_id = rh.id AND er.cumplido
              )
          ) THEN 'Habilitado'
          ELSE 'Pendiente'
        END AS estado_requisitos
        FROM estudiantes e
        LEFT JOIN generos g ON g.id = e.genero_id
        JOIN ciudades ci ON ci.id = e.ciudad_id
        JOIN carreras c ON c.id = e.carrera_id
        JOIN facultades f ON f.id = c.facultad_id
        JOIN niveles_academicos n ON n.id = e.nivel_id
        JOIN jornadas j ON j.id = e.jornada_id
        LEFT JOIN empresas em ON em.id = e.empresa_preferencia_id) t";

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
            $where[] = "(cedula ILIKE :q OR correo_institucional ILIKE :q OR (nombres || ' ' || apellidos) ILIKE :q)";
            $p['q'] = "%$q%";
        }
        foreach (['carreraId' => 'carrera_id', 'nivelId' => 'nivel_id', 'estado' => 'estado', 'estadoRequisitos' => 'estado_requisitos'] as $campo => $col) {
            if (($f[$campo] ?? '') !== '') {
                $where[] = "$col = :$col";
                $p[$col] = $f[$campo];
            }
        }
        $w = implode(' AND ', $where);
        $page = max(1, (int) ($f['page'] ?? 1));
        $per = min(100, max(1, (int) ($f['perPage'] ?? 10)));

        $c = $this->db->prepare('SELECT COUNT(*) FROM ' . self::BASE . " WHERE $w");
        $c->execute($p);
        $total = (int) $c->fetchColumn();

        $s = $this->db->prepare('SELECT * FROM ' . self::BASE . " WHERE $w ORDER BY apellidos, nombres LIMIT $per OFFSET " . ($page - 1) * $per);
        $s->execute($p);
        $rows = $s->fetchAll();
        $reqMap = $this->mapaRequisitos(array_column($rows, 'id'));
        $totalActivos = (int) $this->db->query('SELECT COUNT(*) FROM requisitos_habilitantes WHERE activo')->fetchColumn();

        return [
            'data' => array_map(fn($r) => self::salida($r, $reqMap[(int) $r['id']] ?? [], $totalActivos), $rows),
            'meta' => ['total' => $total, 'page' => $page, 'perPage' => $per],
        ];
    }

    public function buscar(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM ' . self::BASE . ' WHERE id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        if (!$r) return null;
        $reqMap = $this->mapaRequisitos([$id]);
        $totalActivos = (int) $this->db->query('SELECT COUNT(*) FROM requisitos_habilitantes WHERE activo')->fetchColumn();
        return self::salida($r, $reqMap[$id] ?? [], $totalActivos);
    }

    public function crear(array $d, array $reqIds): int
    {
        $this->db->beginTransaction();
        try {
            $cols = array_keys($d);
            $s = $this->db->prepare(sprintf(
                'INSERT INTO estudiantes (%s) VALUES (%s) RETURNING id',
                implode(',', $cols),
                ':' . implode(',:', $cols)
            ));
            $s->execute($d);
            $id = (int) $s->fetchColumn();
            $this->sincronizarRequisitos($id, $reqIds);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function actualizar(int $id, array $d, array $reqIds): void
    {
        $this->db->beginTransaction();
        try {
            $set = implode(',', array_map(fn($c) => "$c = :$c", array_keys($d)));
            $this->db->prepare("UPDATE estudiantes SET $set, updated_at = now() WHERE id = :id")->execute($d + ['id' => $id]);
            $this->sincronizarRequisitos($id, $reqIds);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function desactivar(int $id): void
    {
        $this->db->prepare("UPDATE estudiantes SET estado = 'Inactivo', updated_at = now() WHERE id = ?")->execute([$id]);
    }

    private function sincronizarRequisitos(int $estudianteId, array $reqIds): void
    {
        $this->db->prepare('DELETE FROM estudiante_requisitos WHERE estudiante_id = ?')->execute([$estudianteId]);
        if (!$reqIds) return;
        $ins = $this->db->prepare('INSERT INTO estudiante_requisitos (estudiante_id, requisito_id, cumplido) VALUES (?, ?, true)');
        foreach ($reqIds as $rid) $ins->execute([$estudianteId, $rid]);
    }

    private function mapaRequisitos(array $ids): array
    {
        if (!$ids) return [];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $s = $this->db->prepare("SELECT er.estudiante_id, er.requisito_id FROM estudiante_requisitos er JOIN requisitos_habilitantes rh ON rh.id = er.requisito_id WHERE er.cumplido AND rh.activo AND er.estudiante_id IN ($ph)");
        $s->execute(array_values($ids));
        $map = [];
        foreach ($s->fetchAll() as $r) {
            $map[(int) $r['estudiante_id']][] = (int) $r['requisito_id'];
        }
        return $map;
    }

    private static function salida(array $r, array $reqIds, int $totalReq): array
    {
        $o = ['id' => (int) $r['id']];
        foreach (Estudiante::CAMPOS as $campo => $col) {
            $v = $r[$col];
            $o[$campo] = $campo === 'observado' ? (bool) $v
                : (in_array($campo, self::INTS, true) && $v !== null ? (int) $v : $v);
        }
        foreach (self::DERIVADOS as $campo => $col) {
            $v = $r[$col];
            $o[$campo] = in_array($campo, self::INTS, true) && $v !== null ? (int) $v : $v;
        }
        $o['requisitosCumplidos'] = $reqIds;
        $o['requisitosTotal'] = $totalReq;
        return $o;
    }
}
