<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\{Database, HttpException};

final class MaestroRepository
{
    /**
     * Registro declarativo de todos los catálogos maestros.
     * Todo campo JSON => definición de columna; ningún SQL se arma desde input de usuario.
     */
    public const CATALOGOS = [
        'generos' => [
            'tabla' => 'generos', 'titulo' => 'Géneros', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => ['nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 50]],
        ],
        'jornadas' => [
            'tabla' => 'jornadas', 'titulo' => 'Jornadas de Estudio', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 50],
                'horario' => ['col' => 'horario', 'tipo' => 'str', 'req' => false, 'max' => 60],
            ],
        ],
        'niveles' => [
            'tabla' => 'niveles_academicos', 'titulo' => 'Niveles / Semestres', 'activoCol' => 'activo', 'orden' => 'm.numero',
            'campos' => [
                'numero' => ['col' => 'numero', 'tipo' => 'int', 'req' => true, 'min' => 1, 'max' => 20],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 60],
                'etiqueta' => ['col' => 'etiqueta', 'tipo' => 'str', 'req' => false, 'max' => 80],
                'habilitaPracticas' => ['col' => 'habilita_practicas', 'tipo' => 'bool', 'req' => false],
            ],
        ],
        'requisitos' => [
            'tabla' => 'requisitos_habilitantes', 'titulo' => 'Requisitos Habilitantes', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'codigo' => ['col' => 'codigo', 'tipo' => 'str', 'req' => true, 'max' => 40],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 120],
                'descripcion' => ['col' => 'descripcion', 'tipo' => 'str', 'req' => false, 'max' => 500],
                'obligatorio' => ['col' => 'obligatorio', 'tipo' => 'bool', 'req' => false],
            ],
        ],
        'facultades' => [
            'tabla' => 'facultades', 'titulo' => 'Facultades', 'activoCol' => 'activa', 'orden' => 'm.nombre',
            'campos' => ['nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 100]],
        ],
        'carreras' => [
            'tabla' => 'carreras', 'titulo' => 'Carreras', 'activoCol' => 'activa', 'orden' => 'm.nombre',
            'join' => 'JOIN facultades f ON f.id = m.facultad_id', 'extra' => ', f.nombre AS facultad',
            'campos' => [
                'facultadId' => ['col' => 'facultad_id', 'tipo' => 'int', 'req' => true, 'min' => 1],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 100],
                'horasRequeridas' => ['col' => 'horas_requeridas', 'tipo' => 'int', 'req' => true, 'min' => 40, 'max' => 1000],
            ],
        ],
        'ciudades' => [
            'tabla' => 'ciudades', 'titulo' => 'Ciudades / Cantones', 'activoCol' => 'activa', 'orden' => 'm.id',
            'campos' => ['nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 60]],
        ],
        'periodos' => [
            'tabla' => 'periodos_academicos', 'titulo' => 'Períodos Académicos', 'activoCol' => 'activo', 'orden' => 'm.fecha_inicio DESC',
            'campos' => [
                'codigo' => ['col' => 'codigo', 'tipo' => 'str', 'req' => true, 'max' => 30],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 100],
                'fechaInicio' => ['col' => 'fecha_inicio', 'tipo' => 'date', 'req' => true],
                'fechaFin' => ['col' => 'fecha_fin', 'tipo' => 'date', 'req' => true],
            ],
        ],
        'sectores' => [
            'tabla' => 'sectores', 'titulo' => 'Sectores Empresariales', 'activoCol' => 'activo', 'orden' => 'm.nombre',
            'campos' => ['nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 80]],
        ],
        'estados_convenio' => [
            'tabla' => 'estados_convenio', 'titulo' => 'Estados de Convenio', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'codigo' => ['col' => 'codigo', 'tipo' => 'str', 'req' => true, 'max' => 30],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 60],
                'permiteAsignacion' => ['col' => 'permite_asignacion', 'tipo' => 'bool', 'req' => false],
            ],
        ],
        'empresas' => [
            'tabla' => 'empresas', 'titulo' => 'Empresas Receptora / Convenios', 'activoCol' => 'activa', 'orden' => 'm.nombre',
            'join' => 'JOIN sectores s ON s.id = m.sector_id JOIN ciudades c ON c.id = m.ciudad_id JOIN estados_convenio ec ON ec.id = m.estado_convenio_id',
            'extra' => ', s.nombre AS sector, c.nombre AS ciudad, ec.nombre AS estado_convenio',
            'campos' => [
                'ruc' => ['col' => 'ruc', 'tipo' => 'ruc', 'req' => false, 'max' => 13],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 120],
                'sectorId' => ['col' => 'sector_id', 'tipo' => 'int', 'req' => true, 'min' => 1],
                'ciudadId' => ['col' => 'ciudad_id', 'tipo' => 'int', 'req' => true, 'min' => 1],
                'estadoConvenioId' => ['col' => 'estado_convenio_id', 'tipo' => 'int', 'req' => true, 'min' => 1],
                'direccion' => ['col' => 'direccion', 'tipo' => 'str', 'req' => false, 'max' => 200],
                'convenioFechaFin' => ['col' => 'convenio_fecha_fin', 'tipo' => 'date', 'req' => false],
            ],
        ],
        'areas' => [
            'tabla' => 'areas', 'titulo' => 'Áreas de Práctica', 'activoCol' => 'activo', 'orden' => 'm.nombre',
            'campos' => ['nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 100]],
        ],
        'modalidades' => [
            'tabla' => 'modalidades', 'titulo' => 'Modalidades de Práctica', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 50],
                'descripcion' => ['col' => 'descripcion', 'tipo' => 'str', 'req' => false, 'max' => 120],
            ],
        ],
        'tutores_academicos' => [
            'tabla' => 'tutores_academicos', 'titulo' => 'Tutores Académicos (UG)', 'activoCol' => 'activo', 'orden' => 'm.apellidos, m.nombres',
            'join' => 'JOIN facultades f ON f.id = m.facultad_id', 'extra' => ', f.nombre AS facultad',
            'campos' => [
                'facultadId' => ['col' => 'facultad_id', 'tipo' => 'int', 'req' => true, 'min' => 1],
                'cedula' => ['col' => 'cedula', 'tipo' => 'cedula', 'req' => true],
                'nombres' => ['col' => 'nombres', 'tipo' => 'str', 'req' => true, 'max' => 100],
                'apellidos' => ['col' => 'apellidos', 'tipo' => 'str', 'req' => true, 'max' => 100],
                'titulo' => ['col' => 'titulo', 'tipo' => 'str', 'req' => false, 'max' => 60],
                'correo' => ['col' => 'correo', 'tipo' => 'email', 'req' => true, 'max' => 120],
                'telefono' => ['col' => 'telefono', 'tipo' => 'tel', 'req' => true],
                'cupoMaximo' => ['col' => 'cupo_maximo', 'tipo' => 'int', 'req' => true, 'min' => 1, 'max' => 50],
            ],
        ],
        'tutores_empresariales' => [
            'tabla' => 'tutores_empresariales', 'titulo' => 'Tutores Empresariales', 'activoCol' => 'activo', 'orden' => 'm.apellidos, m.nombres',
            'join' => 'JOIN empresas e ON e.id = m.empresa_id', 'extra' => ', e.nombre AS empresa',
            'campos' => [
                'empresaId' => ['col' => 'empresa_id', 'tipo' => 'int', 'req' => true, 'min' => 1],
                'nombres' => ['col' => 'nombres', 'tipo' => 'str', 'req' => true, 'max' => 100],
                'apellidos' => ['col' => 'apellidos', 'tipo' => 'str', 'req' => true, 'max' => 100],
                'cargo' => ['col' => 'cargo', 'tipo' => 'str', 'req' => true, 'max' => 120],
                'correo' => ['col' => 'correo', 'tipo' => 'email', 'req' => true, 'max' => 120],
                'telefono' => ['col' => 'telefono', 'tipo' => 'tel', 'req' => true],
            ],
        ],
        'roles' => [
            'tabla' => 'roles', 'titulo' => 'Roles de Usuario', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'codigo' => ['col' => 'codigo', 'tipo' => 'str', 'req' => true, 'max' => 30],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 60],
            ],
        ],
        'usuarios' => [
            'tabla' => 'usuarios', 'titulo' => 'Usuarios del Sistema', 'activoCol' => 'activo', 'orden' => 'm.nombre_completo',
            'join' => 'JOIN roles r ON r.id = m.rol_id', 'extra' => ', r.nombre AS rol, r.codigo AS rol_codigo',
            'ocultar' => ['password_hash'],
            'campos' => [
                'rolId' => ['col' => 'rol_id', 'tipo' => 'int', 'req' => true, 'min' => 1],
                'nombreCompleto' => ['col' => 'nombre_completo', 'tipo' => 'str', 'req' => true, 'max' => 150],
                'correo' => ['col' => 'correo', 'tipo' => 'email', 'req' => true, 'max' => 120],
                'password' => ['col' => 'password_hash', 'tipo' => 'password', 'req' => true, 'max' => 100],
            ],
        ],
        'motivos_reasignacion' => [
            'tabla' => 'motivos_reasignacion', 'titulo' => 'Motivos de Reasignación / Cancelación', 'activoCol' => 'activo', 'orden' => 'm.tipo_cambio, m.nombre',
            'campos' => [
                'tipoCambio' => ['col' => 'tipo_cambio', 'tipo' => 'str', 'req' => true, 'enum' => ['empresa', 'tutor', 'cancelacion']],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 150],
            ],
        ],
        'disposiciones_horas' => [
            'tabla' => 'disposiciones_horas', 'titulo' => 'Disposiciones de Horas', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => ['nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 150]],
        ],
        'tipos_documento' => [
            'tabla' => 'tipos_documento', 'titulo' => 'Tipos de Documento', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'codigo' => ['col' => 'codigo', 'tipo' => 'str', 'req' => true, 'max' => 40],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 120],
                'obligatorio' => ['col' => 'obligatorio', 'tipo' => 'bool', 'req' => false],
            ],
        ],
        'categorias_plantilla' => [
            'tabla' => 'categorias_plantilla', 'titulo' => 'Categorías de Plantilla', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => ['nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 100]],
        ],
        'criterios_rubrica' => [
            'tabla' => 'criterios_rubrica', 'titulo' => 'Criterios de Rúbrica', 'activoCol' => 'activo', 'orden' => 'm.tipo_evaluador, m.id',
            'campos' => [
                'tipoEvaluador' => ['col' => 'tipo_evaluador', 'tipo' => 'str', 'req' => true, 'enum' => ['academico', 'empresarial']],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 120],
                'peso' => ['col' => 'peso', 'tipo' => 'num', 'req' => true, 'min' => 0.1, 'max' => 10],
            ],
        ],
        'tipos_notificacion' => [
            'tabla' => 'tipos_notificacion', 'titulo' => 'Tipos de Notificación', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'codigo' => ['col' => 'codigo', 'tipo' => 'str', 'req' => true, 'max' => 40],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 100],
            ],
        ],
        'prioridades' => [
            'tabla' => 'prioridades', 'titulo' => 'Prioridades de Notificación', 'activoCol' => 'activo', 'orden' => 'm.id',
            'campos' => [
                'codigo' => ['col' => 'codigo', 'tipo' => 'str', 'req' => true, 'max' => 30],
                'nombre' => ['col' => 'nombre', 'tipo' => 'str', 'req' => true, 'max' => 60],
                'plazoHoras' => ['col' => 'plazo_horas', 'tipo' => 'int', 'req' => true, 'min' => 0, 'max' => 720],
                'colorBadge' => ['col' => 'color_badge', 'tipo' => 'str', 'req' => true, 'max' => 20],
            ],
        ],
    ];

    private readonly \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    public static function meta(string $catalogo): array
    {
        return self::CATALOGOS[$catalogo] ?? throw new HttpException(404, 'Catálogo maestro no encontrado');
    }

    public function listar(string $catalogo): array
    {
        $m = self::meta($catalogo);
        $sql = sprintf('SELECT m.*%s FROM %s m %s ORDER BY %s',
            $m['extra'] ?? '', $m['tabla'], $m['join'] ?? '', $m['orden']);
        $rows = array_map(fn($r) => self::salida($m, $r), $this->db->query($sql)->fetchAll());
        return ['data' => $rows, 'meta' => ['catalogo' => $catalogo, 'titulo' => $m['titulo']]];
    }

    public function buscar(string $catalogo, int $id): ?array
    {
        $m = self::meta($catalogo);
        $sql = sprintf('SELECT m.*%s FROM %s m %s WHERE m.id = ?',
            $m['extra'] ?? '', $m['tabla'], $m['join'] ?? '');
        $s = $this->db->prepare($sql);
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? self::salida($m, $r) : null;
    }

    public function crear(string $catalogo, array $d): int
    {
        $m = self::meta($catalogo);
        $cols = array_keys($d);
        $s = $this->db->prepare(sprintf('INSERT INTO %s (%s) VALUES (%s) RETURNING id',
            $m['tabla'], implode(',', $cols), ':' . implode(',:', $cols)));
        $s->execute($d);
        return (int) $s->fetchColumn();
    }

    public function actualizar(string $catalogo, int $id, array $d): void
    {
        $m = self::meta($catalogo);
        $set = implode(',', array_map(fn($c) => "$c = :$c", array_keys($d)));
        $this->db->prepare("UPDATE {$m['tabla']} SET $set WHERE id = :id")->execute($d + ['id' => $id]);
    }

    public function cambiarEstado(string $catalogo, int $id, bool $activo): void
    {
        $m = self::meta($catalogo);
        $col = $m['activoCol'];
        $this->db->prepare("UPDATE {$m['tabla']} SET $col = :v WHERE id = :id")->execute(['v' => $activo ? 1 : 0, 'id' => $id]);
    }

    private static function salida(array $m, array $r): array
    {
        $o = ['id' => (int) $r['id'], 'activo' => (bool) $r[$m['activoCol']]];
        foreach ($m['campos'] as $campo => $def) {
            if (($def['tipo'] ?? '') === 'password') continue;
            $v = $r[$def['col']] ?? null;
            $o[$campo] = match ($def['tipo']) {
                'int' => $v !== null ? (int) $v : null,
                'num' => $v !== null ? (float) $v : null,
                'bool' => (bool) $v,
                default => $v,
            };
        }
        foreach (['facultad', 'sector', 'ciudad', 'estado_convenio' => 'estadoConvenio', 'empresa', 'rol', 'rol_codigo' => 'rolCodigo'] as $k => $dest) {
            $col = is_int($k) ? $dest : $k;
            if (array_key_exists($col, $r)) $o[$dest] = $r[$col];
        }
        return $o;
    }
}
