<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, HttpException};
use App\Repositories\VacanteRepository;

final class VacanteController extends Controller
{
    public function __construct(private readonly VacanteRepository $vacantes = new VacanteRepository())
    {
    }

    public function index(): void
    {
        $this->json($this->vacantes->listar($_GET));
    }

    public function store(): void
    {
        [$d, $carreras, $reqs] = $this->datos($this->body());
        try {
            $id = $this->vacantes->crear($d, $carreras, $reqs);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23503') throw new HttpException(422, 'Referencia inválida', ['empresaId' => 'Empresa, área, modalidad, período, tutor o carrera inexistente']);
            throw $e;
        }
        $this->json($this->vacantes->buscar($id), 201);
    }

    public function update(string $id): void
    {
        $this->existente($id);
        [$d, $carreras, $reqs] = $this->datos($this->body());
        try {
            $this->vacantes->actualizar((int) $id, $d, $carreras, $reqs);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23503') throw new HttpException(422, 'Referencia inválida', ['empresaId' => 'Referencia inexistente']);
            throw $e;
        }
        $this->json($this->vacantes->buscar((int) $id));
    }

    public function estado(string $id): void
    {
        $actual = $this->existente($id);
        $body = json_decode(file_get_contents('php://input') ?: '{}', true);
        $activa = $_SERVER['REQUEST_METHOD'] === 'DELETE'
            ? false
            : (is_array($body) && array_key_exists('activa', $body) ? (bool) $body['activa'] : !$actual['activa']);
        $this->vacantes->cambiarEstado((int) $id, $activa);
        $this->json($this->vacantes->buscar((int) $id));
    }

    private function existente(string $id): array
    {
        return $this->vacantes->buscar((int) $id) ?? throw new HttpException(404, 'Vacante no encontrada');
    }

    private function datos(array $in): array
    {
        $e = self::validar($in, $out, $carreras, $reqs);
        if ($e) throw new HttpException(422, 'Datos inválidos', $e);
        return [$out, $carreras, $reqs];
    }

    /** Pura (sin BD): valida campos de vacante, carreras afines y requisitos. */
    public static function validar(array $in, ?array &$out = null, ?array &$carreraIds = null, ?array &$reqs = null): array
    {
        $e = [];
        $out = [];
        $carreraIds = [];
        $reqs = [];
        $id = function (string $k) use (&$e, $in): ?int {
            $n = filter_var($in[$k] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($n === false) { $e[$k] = 'Obligatorio'; return null; }
            return $n;
        };

        $empresaId = $id('empresaId');
        $areaId = $id('areaId');
        $modalidadId = $id('modalidadId');
        $periodoId = $id('periodoId');
        $tutorId = $id('tutorEmpresarialId');

        $cargo = trim((string) ($in['cargo'] ?? ''));
        if ($cargo === '' || mb_strlen($cargo) > 150) $e['cargo'] = 'Obligatorio (máx. 150 caracteres)';

        $ubicacion = trim((string) ($in['ubicacion'] ?? ''));
        if ($ubicacion === '' || mb_strlen($ubicacion) > 200) $e['ubicacion'] = 'Obligatorio (máx. 200 caracteres)';

        $cupos = filter_var($in['cupos'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
        if ($cupos === false) $e['cupos'] = 'Número entre 0 y 100';

        $fecha = trim((string) ($in['fechaLimite'] ?? ''));
        $f = \DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$f || $f->format('Y-m-d') !== $fecha) $e['fechaLimite'] = 'Fecha inválida';

        if (!is_array($in['carreraIds'] ?? null) || count($in['carreraIds']) === 0) {
            $e['carreraIds'] = 'Seleccione al menos una carrera';
        } else {
            foreach ($in['carreraIds'] as $cid) {
                $n = filter_var($cid, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($n === false) { $e['carreraIds'] = 'Carrera inválida'; break; }
                $carreraIds[] = $n;
            }
            $carreraIds = array_values(array_unique($carreraIds));
        }

        $rawReqs = is_array($in['requisitos'] ?? null) ? $in['requisitos'] : preg_split('/\r?\n/', (string) ($in['requisitos'] ?? ''));
        $reqs = array_values(array_filter(array_map(fn($x) => trim((string) $x), $rawReqs), fn($x) => $x !== ''));
        if (!$reqs) $e['requisitos'] = 'Ingrese al menos un requisito';

        if (!$e) {
            $out = [
                'empresa_id' => $empresaId,
                'area_id' => $areaId,
                'modalidad_id' => $modalidadId,
                'periodo_id' => $periodoId,
                'tutor_empresarial_id' => $tutorId,
                'cargo' => $cargo,
                'ubicacion' => $ubicacion,
                'cupos' => $cupos,
                'fecha_limite' => $fecha,
            ];
            if (array_key_exists('activa', $in)) $out['activa'] = filter_var($in['activa'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        return $e;
    }
}
