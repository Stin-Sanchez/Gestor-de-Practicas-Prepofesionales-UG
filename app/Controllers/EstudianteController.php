<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, HttpException};
use App\Models\Estudiante;
use App\Repositories\EstudianteRepository;

final class EstudianteController extends Controller
{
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
        [$d, $reqs] = $this->datos($this->body());
        try {
            $id = $this->estudiantes->crear($d, $reqs);
        } catch (\PDOException $e) {
            $this->duplicado($e);
        }
        $this->json($this->estudiantes->buscar($id), 201);
    }

    public function update(string $id): void
    {
        $this->existente($id);
        [$d, $reqs] = $this->datos($this->body());
        try {
            $this->estudiantes->actualizar((int) $id, $d, $reqs);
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
        if ($e->getCode() === '23503') throw new HttpException(422, 'Datos inválidos', ['carreraId' => 'Catálogo o referencia inexistente']);
        throw $e;
    }

    /** Valida el JSON y devuelve [columnasEstudiante, requisitosCumplidosIds]. */
    private function datos(array $in): array
    {
        $errores = self::validar($in, $out, $reqs);
        if ($errores) throw new HttpException(422, 'Datos inválidos', $errores);
        return [$out, $reqs];
    }

    /** Pura (sin BD): valida campos contra reglas estructurales (catálogos validados por FK en PostgreSQL). */
    public static function validar(array $in, ?array &$out = null, ?array &$reqIds = null): array
    {
        $e = [];
        $out = [];
        $reqIds = [];
        $txt = fn(string $k) => trim((string) ($in[$k] ?? ''));
        $id = function (string $k, bool $req) use (&$e, $in): ?int {
            if (($in[$k] ?? '') === '' || $in[$k] === null) {
                if ($req) $e[$k] = 'Obligatorio';
                return null;
            }
            $n = filter_var($in[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($n === false) $e[$k] = 'Valor no válido';
            return $n === false ? null : $n;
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
        if (!filter_var($v['correoInstitucional'], FILTER_VALIDATE_EMAIL) || !str_ends_with($v['correoInstitucional'], '@ug.edu.ec')) {
            $e['correoInstitucional'] = 'Debe ser un correo @ug.edu.ec';
        }

        $v['generoId'] = $id('generoId', false);
        $v['ciudadId'] = $id('ciudadId', true);
        $v['carreraId'] = $id('carreraId', true);
        $v['nivelId'] = $id('nivelId', true);
        $v['jornadaId'] = $id('jornadaId', true);
        $v['empresaPreferenciaId'] = $id('empresaPreferenciaId', false);

        $v['creditosAprobados'] = filter_var($in['creditosAprobados'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
        if ($v['creditosAprobados'] === false) $e['creditosAprobados'] = 'Entre 0 y 100';

        if (isset($in['requisitosCumplidos'])) {
            if (!is_array($in['requisitosCumplidos'])) {
                $e['requisitosCumplidos'] = 'Formato de requisitos inválido';
            } else {
                foreach ($in['requisitosCumplidos'] as $r) {
                    $rid = filter_var($r, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($rid === false) { $e['requisitosCumplidos'] = 'Requisito inválido'; break; }
                    $reqIds[] = $rid;
                }
                $reqIds = array_values(array_unique($reqIds));
            }
        }

        if (array_key_exists('observado', $in)) $v['observado'] = filter_var($in['observado'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

        foreach (Estudiante::CAMPOS as $campo => $col) {
            if (array_key_exists($campo, $v)) $out[$col] = $v[$campo];
        }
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
