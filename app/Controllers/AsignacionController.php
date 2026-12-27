<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, HttpException};
use App\Repositories\AsignacionRepository;

final class AsignacionController extends Controller
{
    private const ESTADOS = ['Pendiente', 'En Progreso', 'Completada', 'Cancelada'];

    public function __construct(private readonly AsignacionRepository $asignaciones = new AsignacionRepository())
    {
    }

    public function index(): void
    {
        $this->json($this->asignaciones->listar($_GET));
    }

    public function store(): void
    {
        $d = $this->datos($this->body());
        try {
            $id = $this->asignaciones->crear($d);
        } catch (\PDOException $e) {
            $this->sqlError($e);
        }
        $this->json($this->asignaciones->buscar($id), 201);
    }

    public function update(string $id): void
    {
        $this->existente($id);
        $d = $this->datos($this->body());
        try {
            $this->asignaciones->actualizar((int) $id, $d);
        } catch (\PDOException $e) {
            $this->sqlError($e);
        }
        $this->json($this->asignaciones->buscar((int) $id));
    }

    public function horas(string $id): void
    {
        $this->existente($id);
        $in = $this->body();
        $e = self::validarAvance($in, $horas, $actividad, $obs, $estado);
        if ($e) throw new HttpException(422, 'Datos inválidos', $e);
        $this->asignaciones->registrarAvance((int) $id, $horas, $actividad, $obs, $estado);
        $this->json($this->asignaciones->buscar((int) $id));
    }

    private function existente(string $id): array
    {
        return $this->asignaciones->buscar((int) $id) ?? throw new HttpException(404, 'Asignación no encontrada');
    }

    private function sqlError(\PDOException $e): never
    {
        if ($e->getCode() === '23505') throw new HttpException(409, 'El estudiante ya tiene una asignación de práctica activa');
        if ($e->getCode() === '23503') throw new HttpException(422, 'Referencia inválida', ['estudianteId' => 'Estudiante, empresa, tutor, período o modalidad inexistente']);
        throw $e;
    }

    private function datos(array $in): array
    {
        $e = self::validar($in, $out);
        if ($e) throw new HttpException(422, 'Datos inválidos', $e);
        return $out;
    }

    /** Pura (sin BD): valida payload de asignación. */
    public static function validar(array $in, ?array &$out = null): array
    {
        $e = [];
        $out = [];
        $id = function (string $k, bool $req = true) use (&$e, $in): ?int {
            if (($in[$k] ?? '') === '' || $in[$k] === null) {
                if ($req) $e[$k] = 'Obligatorio';
                return null;
            }
            $n = filter_var($in[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($n === false) $e[$k] = 'Valor inválido';
            return $n === false ? null : $n;
        };

        $estId = $id('estudianteId');
        $empId = $id('empresaId');
        $perId = $id('periodoId');
        $modId = $id('modalidadId');
        $taId = $id('tutorAcademicoId');
        $teId = $id('tutorEmpresarialId');
        $postId = $id('postulacionId', false);
        $vacId = $id('vacanteId', false);

        $fi = trim((string) ($in['fechaInicio'] ?? ''));
        $ff = trim((string) ($in['fechaFin'] ?? ''));
        $dfi = \DateTime::createFromFormat('Y-m-d', $fi);
        $dff = \DateTime::createFromFormat('Y-m-d', $ff);
        if (!$dfi || $dfi->format('Y-m-d') !== $fi) $e['fechaInicio'] = 'Fecha inválida';
        if (!$dff || $dff->format('Y-m-d') !== $ff) $e['fechaFin'] = 'Fecha inválida';
        if (empty($e['fechaInicio']) && empty($e['fechaFin']) && $ff < $fi) {
            $e['fechaFin'] = 'Debe ser mayor o igual a la fecha de inicio';
        }

        $horas = filter_var($in['horasRequeridas'] ?? 240, FILTER_VALIDATE_INT, ['options' => ['min_range' => 40, 'max_range' => 1000]]);
        if ($horas === false) $e['horasRequeridas'] = 'Entre 40 y 1000 horas';

        $estado = trim((string) ($in['estado'] ?? 'Pendiente'));
        if (!in_array($estado, self::ESTADOS, true)) $e['estado'] = 'Estado no permitido';

        if (!$e) {
            $out = [
                'estudiante_id' => $estId,
                'postulacion_id' => $postId,
                'empresa_id' => $empId,
                'vacante_id' => $vacId,
                'periodo_id' => $perId,
                'modalidad_id' => $modId,
                'tutor_academico_id' => $taId,
                'tutor_empresarial_id' => $teId,
                'fecha_inicio' => $fi,
                'fecha_fin' => $ff,
                'horas_requeridas' => $horas,
                'observaciones' => trim((string) ($in['observaciones'] ?? '')),
                'estado' => $estado,
            ];
        }
        return $e;
    }

    /** Pura (sin BD): valida registro de avance / cambio de estado. */
    public static function validarAvance(array $in, ?float &$horas = null, ?string &$actividad = null, ?string &$obs = null, ?string &$estado = null): array
    {
        $e = [];
        $hRaw = $in['horas'] ?? 0;
        if (!is_numeric($hRaw) || (float) $hRaw < 0 || (float) $hRaw > 240) {
            $e['horas'] = 'Entre 0 y 240 horas';
        }
        $horas = round((float) $hRaw, 2);
        $actividad = trim((string) ($in['actividad'] ?? ''));
        $obs = trim((string) ($in['observacion'] ?? ''));
        $estRaw = trim((string) ($in['estado'] ?? ''));
        $estado = $estRaw === '' ? null : $estRaw;
        if ($estado !== null && !in_array($estado, ['Pendiente', 'En Progreso', 'Completada'], true)) {
            $e['estado'] = 'Estado inválido';
        }
        if ($horas <= 0 && $estado === null && $obs === '') {
            $e['horas'] = 'Ingrese horas o actualice estado/observación';
        }
        return $e;
    }
}
