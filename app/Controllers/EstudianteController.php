<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, HttpException};
use App\Models\Estudiante;
use App\Repositories\EstudianteRepository;

final class EstudianteController extends Controller
{
    private const GENEROS = ['Femenino', 'Masculino', 'No especifica'];
    private const JORNADAS = ['Matutina', 'Vespertina', 'Nocturna'];

    public function __construct(private readonly EstudianteRepository $estudiantes = new EstudianteRepository())
    {
    }

    public function index(): void
    {
        $this->json($this->estudiantes->listar($_GET));
    }

    public function show(string $id): void
    {
        $this->json($this->existente($id));
    }

    public function store(): void
    {
        $d = $this->datos($this->body());
        try {
            $id = $this->estudiantes->crear($d);
        } catch (\PDOException $e) {
            $this->duplicado($e);
        }
        $this->json($this->estudiantes->buscar($id), 201);
    }

    public function update(string $id): void
    {
        $this->existente($id);
        $d = $this->datos($this->body());
        try {
            $this->estudiantes->actualizar((int) $id, $d);
        } catch (\PDOException $e) {
            $this->duplicado($e);
        }
        $this->json($this->estudiantes->buscar((int) $id));
    }

    public function destroy(string $id): void
    {
        $this->existente($id);
        $this->estudiantes->desactivar((int) $id);
        $this->json($this->estudiantes->buscar((int) $id));
    }

    private function existente(string $id): array
    {
        return $this->estudiantes->buscar((int) $id) ?? throw new HttpException(404, 'Estudiante no encontrado');
    }

    private function duplicado(\PDOException $e): never
    {
        if ($e->getCode() === '23505') throw new HttpException(409, 'Ya existe un estudiante con esa cédula o correo');
        if ($e->getCode() === '23503') throw new HttpException(422, 'Datos inválidos', ['carreraId' => 'Carrera, cantón o empresa inexistente']);
        throw $e;
    }

    /** Valida el JSON y devuelve columnas listas para guardar; lanza 422 con los errores por campo. */
    private function datos(array $in): array
    {
        $errores = self::validar($in, $out);
        if ($errores) throw new HttpException(422, 'Datos inválidos', $errores);
        return $out;
    }

    /** Pura (sin BD): devuelve errores por campo y llena $out con columna => valor. */
    public static function validar(array $in, ?array &$out = null): array
    {
        $e = []; $out = [];
        $txt = fn(string $k) => trim((string) ($in[$k] ?? ''));
        $enum = function (string $k, array $op, bool $req) use (&$e, $txt): ?string {
            $v = $txt($k);
            if ($v === '') { if ($req) $e[$k] = 'Obligatorio'; return null; }
            if (!in_array($v, $op, true)) { $e[$k] = 'Valor no permitido'; return null; }
            return $v;
        };

        $v = [];
        $v['cedula'] = $txt('cedula');
        if (!self::cedulaValida($v['cedula'])) $e['cedula'] = 'Cédula ecuatoriana inválida';
        foreach (['nombres', 'apellidos', 'direccion'] as $k) {
            $v[$k] = $txt($k);
            if ($v[$k] === '' || mb_strlen($v[$k]) > 200) $e[$k] = 'Obligatorio (máx. 200 caracteres)';
        }
        $v['fechaNacimiento'] = $txt('fechaNacimiento');
        $f = \DateTime::createFromFormat('Y-m-d', $v['fechaNacimiento']);
        if (!$f || $f->format('Y-m-d') !== $v['fechaNacimiento'] || $f > new \DateTime('-15 years')) $e['fechaNacimiento'] = 'Fecha inválida';
        $v['telefono'] = $txt('telefono');
        if (!preg_match('/^09\d{8}$/', $v['telefono'])) $e['telefono'] = 'Formato 09XXXXXXXX';
        $v['correoInstitucional'] = strtolower($txt('correoInstitucional'));
        if (!filter_var($v['correoInstitucional'], FILTER_VALIDATE_EMAIL) || !str_ends_with($v['correoInstitucional'], '@ug.edu.ec'))
            $e['correoInstitucional'] = 'Debe ser un correo @ug.edu.ec';

        $v['genero'] = $enum('genero', self::GENEROS, false);
        $v['jornada'] = $enum('jornada', self::JORNADAS, false) ?? 'Nocturna';
        $id = function (string $k, bool $req) use (&$e, $in): ?int {
            if (($in[$k] ?? '') === '') { if ($req) $e[$k] = 'Obligatorio'; return null; }
            $n = filter_var($in[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($n === false) $e[$k] = 'Valor no válido';
            return $n === false ? null : $n;
        };
        $v['carreraId'] = $id('carreraId', true);
        $v['ciudadId'] = $id('ciudadId', true);
        $v['empresaPreferenciaId'] = $id('empresaPreferenciaId', false);

        $v['semestre'] = filter_var($in['semestre'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
        if ($v['semestre'] === false) $e['semestre'] = 'Entre 1 y 10';
        $v['creditosAprobados'] = filter_var($in['creditosAprobados'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
        if ($v['creditosAprobados'] === false) $e['creditosAprobados'] = 'Entre 0 y 100';

        foreach (['reqMatricula', 'reqCreditos', 'reqSeguro', 'reqImpedimento'] as $k)
            $v[$k] = filter_var($in[$k] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        // "Observado" lo fija el coordinador; solo se escribe si viene en el JSON (un PUT del formulario no lo pisa).
        if (array_key_exists('observado', $in)) $v['observado'] = filter_var($in['observado'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

        foreach (Estudiante::CAMPOS as $campo => $col) if (array_key_exists($campo, $v)) $out[$col] = $v[$campo];
        return $e;
    }

    /** Cédula ecuatoriana: provincia 01-24/30, tercer dígito < 6, verificador módulo 10. */
    public static function cedulaValida(string $c): bool
    {
        if (!preg_match('/^\d{10}$/', $c)) return false;
        $prov = (int) substr($c, 0, 2);
        if (($prov < 1 || $prov > 24) && $prov !== 30 || (int) $c[2] > 5) return false;
        $s = 0;
        for ($i = 0; $i < 9; $i++) {
            $n = (int) $c[$i] * ($i % 2 ? 1 : 2);
            $s += $n > 9 ? $n - 9 : $n;
        }
        return (10 - $s % 10) % 10 === (int) $c[9];
    }
}
