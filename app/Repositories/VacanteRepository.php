<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class VacanteRepository
{
    private const BASE = "SELECT v.*,
        em.nombre AS empresa,
        a.nombre AS area,
        mo.nombre AS modalidad,
        pe.nombre AS periodo,
        t.nombres || ' ' || t.apellidos AS tutor_empresarial
        FROM vacantes v
        JOIN empresas em ON em.id = v.empresa_id
        JOIN areas a ON a.id = v.area_id
        JOIN modalidades mo ON mo.id = v.modalidad_id
        JOIN periodos_academicos pe ON pe.id = v.periodo_id
        JOIN tutores_empresariales t ON t.id = v.tutor_empresarial_id";

    private readonly \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    public function listar(array $f): array
    {
        $where = empty($f['todas']) ? ['v.activa = true'] : ['1=1'];
        $p = [];
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $where[] = "(v.cargo ILIKE :q OR a.nombre ILIKE :q OR em.nombre ILIKE :q OR EXISTS (SELECT 1 FROM vacante_requisitos vr WHERE vr.vacante_id = v.id AND vr.descripcion ILIKE :q))";
            $p['q'] = "%$q%";
        }
        foreach (['areaId' => 'v.area_id', 'empresaId' => 'v.empresa_id', 'periodoId' => 'v.periodo_id'] as $campo => $col) {
            if (($val = filter_var($f[$campo] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) !== false) {
                $where[] = "$col = :$campo";
                $p[$campo] = $val;
            }
        }

        $s = $this->db->prepare(self::BASE . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY v.fecha_limite, v.id');
        $s->execute($p);
        $rows = $s->fetchAll();

        $ids = array_column($rows, 'id');
        $carrerasMap = $this->mapaCarreras($ids);
        $reqsMap = $this->mapaRequisitos($ids);

        $tot = $this->db->query('SELECT COUNT(*) AS activas, COALESCE(SUM(cupos), 0) AS cupos FROM vacantes WHERE activa = true')->fetch();

        return [
            'data' => array_map(fn($r) => self::salida($r, $carrerasMap[(int) $r['id']] ?? [], $reqsMap[(int) $r['id']] ?? []), $rows),
            'meta' => [
                'activas' => (int) $tot['activas'],
                'cuposTotales' => (int) $tot['cupos'],
            ],
        ];
    }

    public function buscar(int $id): ?array
    {
        $s = $this->db->prepare(self::BASE . ' WHERE v.id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        if (!$r) return null;
        return self::salida($r, $this->mapaCarreras([$id])[$id] ?? [], $this->mapaRequisitos([$id])[$id] ?? []);
    }

    public function crear(array $d, array $carreraIds, array $requisitos): int
    {
        $this->db->beginTransaction();
        try {
            $cols = array_keys($d);
            $s = $this->db->prepare(sprintf('INSERT INTO vacantes (%s) VALUES (%s) RETURNING id', implode(',', $cols), ':' . implode(',:', $cols)));
            $s->execute($d);
            $id = (int) $s->fetchColumn();
            $this->sincronizarHijas($id, $carreraIds, $requisitos);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function actualizar(int $id, array $d, array $carreraIds, array $requisitos): void
    {
        $this->db->beginTransaction();
        try {
            $set = implode(',', array_map(fn($c) => "$c = :$c", array_keys($d)));
            $this->db->prepare("UPDATE vacantes SET $set WHERE id = :id")->execute($d + ['id' => $id]);
            $this->sincronizarHijas($id, $carreraIds, $requisitos);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function cambiarEstado(int $id, bool $activa): void
    {
        $this->db->prepare('UPDATE vacantes SET activa = ? WHERE id = ?')->execute([$activa ? 1 : 0, $id]);
    }

    private function sincronizarHijas(int $vacanteId, array $carreraIds, array $requisitos): void
    {
        $this->db->prepare('DELETE FROM vacante_carreras WHERE vacante_id = ?')->execute([$vacanteId]);
        $insC = $this->db->prepare('INSERT INTO vacante_carreras (vacante_id, carrera_id) VALUES (?, ?)');
        foreach ($carreraIds as $cid) $insC->execute([$vacanteId, $cid]);

        $this->db->prepare('DELETE FROM vacante_requisitos WHERE vacante_id = ?')->execute([$vacanteId]);
        $insR = $this->db->prepare('INSERT INTO vacante_requisitos (vacante_id, orden, descripcion) VALUES (?, ?, ?)');
        foreach (array_values($requisitos) as $i => $txt) $insR->execute([$vacanteId, $i + 1, $txt]);
    }

    private function mapaCarreras(array $ids): array
    {
        if (!$ids) return [];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $s = $this->db->prepare("SELECT vc.vacante_id, c.id, c.nombre FROM vacante_carreras vc JOIN carreras c ON c.id = vc.carrera_id WHERE vc.vacante_id IN ($ph) ORDER BY c.nombre");
        $s->execute(array_values($ids));
        $m = [];
        foreach ($s->fetchAll() as $r) $m[(int) $r['vacante_id']][] = ['id' => (int) $r['id'], 'nombre' => $r['nombre']];
        return $m;
    }

    private function mapaRequisitos(array $ids): array
    {
        if (!$ids) return [];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $s = $this->db->prepare("SELECT vacante_id, descripcion FROM vacante_requisitos WHERE vacante_id IN ($ph) ORDER BY orden, id");
        $s->execute(array_values($ids));
        $m = [];
        foreach ($s->fetchAll() as $r) $m[(int) $r['vacante_id']][] = $r['descripcion'];
        return $m;
    }

    private static function salida(array $r, array $carreras, array $requisitos): array
    {
        return [
            'id' => (int) $r['id'],
            'empresaId' => (int) $r['empresa_id'],
            'empresa' => $r['empresa'],
            'areaId' => (int) $r['area_id'],
            'area' => $r['area'],
            'modalidadId' => (int) $r['modalidad_id'],
            'modalidad' => $r['modalidad'],
            'periodoId' => (int) $r['periodo_id'],
            'periodo' => $r['periodo'],
            'tutorEmpresarialId' => (int) $r['tutor_empresarial_id'],
            'tutorEmpresarial' => $r['tutor_empresarial'],
            'cargo' => $r['cargo'],
            'ubicacion' => $r['ubicacion'],
            'cupos' => (int) $r['cupos'],
            'carreras' => $carreras,
            'carreraIds' => array_column($carreras, 'id'),
            'carrerasAfines' => implode(' / ', array_column($carreras, 'nombre')),
            'requisitos' => $requisitos,
            'fechaLimite' => $r['fecha_limite'],
            'activa' => (bool) $r['activa'],
        ];
    }
}
