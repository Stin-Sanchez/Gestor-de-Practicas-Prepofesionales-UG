<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class CatalogoRepository
{
    private readonly \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    public function todos(): array
    {
        $q = fn(string $sql) => $this->db->query($sql)->fetchAll();
        return [
            'facultades' => $q('SELECT id, nombre FROM facultades WHERE activa ORDER BY nombre'),
            'carreras' => array_map(
                fn($c) => [
                    'id' => (int) $c['id'], 'facultadId' => (int) $c['facultad_id'],
                    'nombre' => $c['nombre'], 'horasRequeridas' => (int) $c['horas_requeridas'], 'facultad' => $c['facultad'],
                ],
                $q('SELECT c.id, c.facultad_id, c.nombre, c.horas_requeridas, f.nombre AS facultad FROM carreras c JOIN facultades f ON f.id = c.facultad_id WHERE c.activa ORDER BY c.nombre')
            ),
            'ciudades' => $q('SELECT id, nombre FROM ciudades WHERE activa ORDER BY id'),
            'generos' => $q('SELECT id, nombre FROM generos WHERE activo ORDER BY id'),
            'jornadas' => $q('SELECT id, nombre, horario FROM jornadas WHERE activo ORDER BY id'),
            'niveles' => array_map(
                fn($n) => [
                    'id' => (int) $n['id'], 'numero' => (int) $n['numero'], 'nombre' => $n['nombre'],
                    'etiqueta' => $n['etiqueta'], 'habilitaPracticas' => (bool) $n['habilita_practicas'],
                ],
                $q('SELECT id, numero, nombre, etiqueta, habilita_practicas FROM niveles_academicos WHERE activo ORDER BY numero')
            ),
            'requisitos' => array_map(
                fn($r) => [
                    'id' => (int) $r['id'], 'codigo' => $r['codigo'], 'nombre' => $r['nombre'],
                    'descripcion' => $r['descripcion'], 'obligatorio' => (bool) $r['obligatorio'],
                ],
                $q('SELECT id, codigo, nombre, descripcion, obligatorio FROM requisitos_habilitantes WHERE activo ORDER BY id')
            ),
            'sectores' => $q('SELECT id, nombre FROM sectores WHERE activo ORDER BY nombre'),
            'estadosConvenio' => array_map(
                fn($e) => ['id' => (int) $e['id'], 'codigo' => $e['codigo'], 'nombre' => $e['nombre'], 'permiteAsignacion' => (bool) $e['permite_asignacion']],
                $q('SELECT id, codigo, nombre, permite_asignacion FROM estados_convenio WHERE activo ORDER BY id')
            ),
            'empresas' => array_map(
                fn($e) => [
                    'id' => (int) $e['id'], 'nombre' => $e['nombre'], 'sector' => $e['sector'],
                    'ciudad' => $e['ciudad'], 'direccion' => $e['direccion'],
                    'estadoConvenio' => $e['estado_convenio'], 'permiteAsignacion' => (bool) $e['permite_asignacion'],
                ],
                $q('SELECT e.id, e.nombre, e.direccion, s.nombre AS sector, c.nombre AS ciudad, ec.nombre AS estado_convenio, ec.permite_asignacion FROM empresas e JOIN sectores s ON s.id = e.sector_id JOIN ciudades c ON c.id = e.ciudad_id JOIN estados_convenio ec ON ec.id = e.estado_convenio_id WHERE e.activa ORDER BY e.nombre')
            ),
            'areas' => $q('SELECT id, nombre FROM areas WHERE activo ORDER BY nombre'),
            'modalidades' => $q('SELECT id, nombre, descripcion FROM modalidades WHERE activo ORDER BY id'),
            'periodos' => $q('SELECT id, codigo, nombre FROM periodos_academicos WHERE activo ORDER BY fecha_inicio DESC'),
            'roles' => $q('SELECT id, codigo, nombre FROM roles WHERE activo ORDER BY id'),
            'motivosReasignacion' => $q('SELECT id, tipo_cambio AS "tipoCambio", nombre FROM motivos_reasignacion WHERE activo ORDER BY tipo_cambio, nombre'),
            'disposicionesHoras' => $q('SELECT id, nombre FROM disposiciones_horas WHERE activo ORDER BY id'),
            'tutoresAcademicos' => $q("SELECT t.id, t.facultad_id AS \"facultadId\", f.nombre AS facultad, TRIM(t.titulo || ' ' || t.nombres || ' ' || t.apellidos) AS nombre FROM tutores_academicos t JOIN facultades f ON f.id = t.facultad_id WHERE t.activo ORDER BY t.apellidos, t.nombres"),
            'tutoresEmpresariales' => $q("SELECT t.id, t.empresa_id AS \"empresaId\", e.nombre AS empresa, t.nombres || ' ' || t.apellidos AS nombre, t.cargo FROM tutores_empresariales t JOIN empresas e ON e.id = t.empresa_id WHERE t.activo ORDER BY t.apellidos, t.nombres"),
        ];
    }
}
