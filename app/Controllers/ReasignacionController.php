<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, HttpException};
use App\Repositories\ReasignacionRepository;

final class ReasignacionController extends Controller
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const EXT_MIME = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];

    public function __construct(private readonly ReasignacionRepository $reasignaciones = new ReasignacionRepository())
    {
    }

    public function index(): void
    {
        $this->json($this->reasignaciones->listar($_GET));
    }

    public function store(): void
    {
        $file = $_FILES['evidencia'] ?? [];
        $e = self::validar($_POST, $file, $out);
        if ($e) throw new HttpException(422, 'Datos inválidos', $e);

        $guardar = function () use ($file): string {
            $dir = dirname(__DIR__, 2) . '/storage/uploads';
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new HttpException(500, 'No se pudo preparar directorio de evidencias');
            }
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            $dest = 'ev_' . bin2hex(random_bytes(12)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $dest)) {
                throw new HttpException(500, 'No se pudo guardar la evidencia');
            }
            return $dest;
        };

        try {
            $id = $this->reasignaciones->crear($out, $guardar);
        } catch (\PDOException $ex) {
            if ($ex->getCode() === '23503') throw new HttpException(422, 'Referencia inválida', ['asignacionId' => 'Asignación o catálogo inexistente']);
            throw $ex;
        }
        $this->json($this->reasignaciones->buscar($id), 201);
    }

    public function resolver(string $id): void
    {
        $in = $this->body();
        $estado = trim((string) ($in['estado'] ?? ''));
        if (!in_array($estado, ['Aprobado', 'Rechazado'], true)) {
            throw new HttpException(422, 'Datos inválidos', ['estado' => 'Debe ser Aprobado o Rechazado']);
        }
        $obs = trim((string) ($in['observacionRevision'] ?? ''));
        $this->reasignaciones->resolver((int) $id, $estado, $obs);
        $this->json($this->reasignaciones->buscar((int) $id));
    }

    public function evidencia(string $id): void
    {
        $r = $this->reasignaciones->buscar((int) $id) ?? throw new HttpException(404, 'Solicitud no encontrada');
        if (!$r['tieneEvidencia']) throw new HttpException(404, 'Este registro no tiene archivo físico adjunto');
        $abs = $this->reasignaciones->rutaAbsoluta($r['evidenciaRuta']);
        if (!is_file($abs)) throw new HttpException(404, 'Archivo no encontrado');

        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        header('Content-Type: ' . (self::EXT_MIME[$ext] ?? 'application/octet-stream'));
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $r['evidenciaNombre']) . '"');
        header('Content-Length: ' . filesize($abs));
        readfile($abs);
    }

    /** Pura (sin BD): valida solicitud de cambio/reasignación y archivo de soporte. */
    public static function validar(array $in, array $file, ?array &$out = null): array
    {
        $e = [];
        $out = [];
        $id = function (string $k, bool $req = false) use (&$e, $in): ?int {
            if (($in[$k] ?? '') === '' || $in[$k] === null) {
                if ($req) $e[$k] = 'Obligatorio';
                return null;
            }
            $n = filter_var($in[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($n === false) $e[$k] = 'Valor inválido';
            return $n === false ? null : $n;
        };

        $asigId = $id('asignacionId', true);
        $tipo = trim((string) ($in['tipoCambio'] ?? ''));
        if (!in_array($tipo, ['empresa', 'tutor', 'cancelacion'], true)) $e['tipoCambio'] = 'Tipo inválido';

        $empNva = $id('empresaNuevaId', $tipo === 'empresa');
        $areaNva = $id('areaNuevaId', false);
        $modNva = $id('modalidadNuevaId', $tipo === 'empresa');
        $teNvo = $id('tutorEmpresarialNuevoId', $tipo === 'empresa');
        $taNvo = $id('tutorAcademicoNuevoId', $tipo === 'tutor');
        $motivoId = $id('motivoId', $tipo === 'tutor' || $tipo === 'cancelacion');
        $dispId = $id('disposicionHorasId', $tipo === 'cancelacion');

        $detalle = trim((string) ($in['detalleMotivo'] ?? ''));
        if (mb_strlen($detalle) < 20 || mb_strlen($detalle) > 2000) {
            $e['detalleMotivo'] = 'Ingrese entre 20 y 2000 caracteres';
        }
        if (!filter_var($in['declaracion'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $e['declaracion'] = 'Debe aceptar la declaración reglamentaria';
        }

        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $size = (int) ($file['size'] ?? 0);
        $name = trim((string) ($file['name'] ?? ''));
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($err !== UPLOAD_ERR_OK || $name === '') {
            $e['evidencia'] = 'Adjunte evidencia en PDF, PNG o JPG';
        } elseif ($size <= 0 || $size > self::MAX_BYTES) {
            $e['evidencia'] = 'El archivo debe pesar máximo 5 MB';
        } elseif (!isset(self::EXT_MIME[$ext])) {
            $e['evidencia'] = 'Formato permitido: PDF, PNG o JPG';
        }

        if (!$e) {
            $out = [
                'asignacion_id' => $asigId,
                'tipo_cambio' => $tipo,
                'motivo_id' => $motivoId,
                'disposicion_horas_id' => $dispId,
                'empresa_nueva_id' => $empNva,
                'tutor_academico_nuevo_id' => $taNvo,
                'tutor_empresarial_nuevo_id' => $teNvo,
                'area_nueva_id' => $areaNva,
                'modalidad_nueva_id' => $modNva,
                'detalle_motivo' => $detalle,
                'evidencia_nombre' => mb_substr(basename($name), 0, 180),
            ];
        }
        return $e;
    }
}
