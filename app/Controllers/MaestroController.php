<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, HttpException};
use App\Repositories\MaestroRepository;

final class MaestroController extends Controller
{
    public function __construct(private readonly MaestroRepository $maestros = new MaestroRepository())
    {
    }

    public function index(string $catalogo): void
    {
        $this->json($this->maestros->listar($catalogo));
    }

    public function store(string $catalogo): void
    {
        $d = $this->datos($catalogo, $this->body(), false);
        try {
            $id = $this->maestros->crear($catalogo, $d);
        } catch (\PDOException $e) {
            $this->errorSql($e);
        }
        $this->json($this->maestros->buscar($catalogo, $id), 201);
    }

    public function update(string $catalogo, string $id): void
    {
        $this->existente($catalogo, $id);
        $d = $this->datos($catalogo, $this->body(), true);
        try {
            $this->maestros->actualizar($catalogo, (int) $id, $d);
        } catch (\PDOException $e) {
            $this->errorSql($e);
        }
        $this->json($this->maestros->buscar($catalogo, (int) $id));
    }

    public function estado(string $catalogo, string $id): void
    {
        $actual = $this->existente($catalogo, $id);
        $body = json_decode(file_get_contents('php://input') ?: '{}', true);
        $activo = $_SERVER['REQUEST_METHOD'] === 'DELETE'
            ? false
            : (is_array($body) && array_key_exists('activo', $body) ? (bool) $body['activo'] : !$actual['activo']);
        $this->maestros->cambiarEstado($catalogo, (int) $id, $activo);
        $this->json($this->maestros->buscar($catalogo, (int) $id));
    }

    private function existente(string $catalogo, string $id): array
    {
        return $this->maestros->buscar($catalogo, (int) $id) ?? throw new HttpException(404, 'Registro no encontrado');
    }

    private function errorSql(\PDOException $e): never
    {
        if ($e->getCode() === '23505') throw new HttpException(409, 'Ya existe un registro con ese código, nombre, cédula, RUC o correo');
        if ($e->getCode() === '23503') throw new HttpException(422, 'Referencia inválida', ['general' => 'La relación seleccionada no existe']);
        throw $e;
    }

    private function datos(string $catalogo, array $in, bool $esUpdate): array
    {
        $errores = self::validar($catalogo, $in, $esUpdate, $out);
        if ($errores) throw new HttpException(422, 'Datos inválidos', $errores);
        return $out;
    }

    /** Pura (sin BD): valida según la definición declarativa en MaestroRepository::CATALOGOS. */
    public static function validar(string $catalogo, array $in, bool $esUpdate = false, ?array &$out = null): array
    {
        $m = MaestroRepository::meta($catalogo);
        $e = [];
        $out = [];

        foreach ($m['campos'] as $campo => $def) {
            $req = (bool) ($def['req'] ?? false);
            $tipo = $def['tipo'];
            $col = $def['col'];

            if ($tipo === 'password') {
                $raw = (string) ($in[$campo] ?? '');
                if ($raw === '') {
                    if ($req && !$esUpdate) $e[$campo] = 'Obligatorio (mín. 6 caracteres)';
                    continue;
                }
                if (mb_strlen($raw) < 6) { $e[$campo] = 'Mínimo 6 caracteres'; continue; }
                $out[$col] = password_hash($raw, PASSWORD_DEFAULT);
                continue;
            }

            if ($tipo === 'bool') {
                $out[$col] = filter_var($in[$campo] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                continue;
            }

            $val = trim((string) ($in[$campo] ?? ''));
            if ($val === '') {
                if ($req) $e[$campo] = 'Obligatorio';
                else $out[$col] = in_array($tipo, ['date', 'ruc'], true) ? null : '';
                continue;
            }

            if ($tipo === 'int') {
                $opt = ['min_range' => $def['min'] ?? 0];
                if (isset($def['max'])) $opt['max_range'] = $def['max'];
                $n = filter_var($in[$campo], FILTER_VALIDATE_INT, ['options' => $opt]);
                if ($n === false) $e[$campo] = 'Número entero inválido';
                else $out[$col] = $n;
            } elseif ($tipo === 'num') {
                if (!is_numeric($val) || (float) $val < ($def['min'] ?? 0) || (isset($def['max']) && (float) $val > $def['max'])) {
                    $e[$campo] = 'Valor numérico fuera de rango';
                } else {
                    $out[$col] = round((float) $val, 2);
                }
            } elseif ($tipo === 'date') {
                $f = \DateTime::createFromFormat('Y-m-d', $val);
                if (!$f || $f->format('Y-m-d') !== $val) $e[$campo] = 'Fecha inválida (YYYY-MM-DD)';
                else $out[$col] = $val;
            } elseif ($tipo === 'email') {
                $mail = strtolower($val);
                if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) $e[$campo] = 'Correo inválido';
                else $out[$col] = $mail;
            } elseif ($tipo === 'cedula') {
                if (!EstudianteController::cedulaValida($val)) $e[$campo] = 'Cédula ecuatoriana inválida';
                else $out[$col] = $val;
            } elseif ($tipo === 'tel') {
                if (!preg_match('/^09\d{8}$/', $val)) $e[$campo] = 'Formato 09XXXXXXXX';
                else $out[$col] = $val;
            } elseif ($tipo === 'ruc') {
                if (!preg_match('/^\d{10}001$/', $val)) $e[$campo] = 'RUC ecuatoriano inválido (13 dígitos)';
                else $out[$col] = $val;
            } else {
                if (isset($def['enum']) && !in_array($val, $def['enum'], true)) {
                    $e[$campo] = 'Valor no permitido';
                } elseif (isset($def['max']) && mb_strlen($val) > $def['max']) {
                    $e[$campo] = "Máximo {$def['max']} caracteres";
                } else {
                    $out[$col] = $val;
                }
            }
        }

        if ($catalogo === 'periodos' && isset($out['fecha_inicio'], $out['fecha_fin']) && $out['fecha_fin'] < $out['fecha_inicio']) {
            $e['fechaFin'] = 'La fecha fin debe ser mayor o igual a la fecha inicio';
        }
        if (array_key_exists('activo', $in)) {
            $out[$m['activoCol']] = filter_var($in['activo'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        return $e;
    }
}
