<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, HttpException};
use App\Repositories\PostulacionRepository;

final class PostulacionController extends Controller
{
    private const MAX_PDF_BYTES = 5 * 1024 * 1024;

    public function __construct(private readonly PostulacionRepository $postulaciones = new PostulacionRepository())
    {
    }

    public function index(): void
    {
        $this->json($this->postulaciones->listar($_GET));
    }

    public function store(): void
    {
        $file = $_FILES['curriculum'] ?? [];
        $errores = self::validar($_POST, $file, $out);
        if ($errores) throw new HttpException(422, 'Datos inválidos', $errores);

        $guardar = function () use ($file): string {
            $dir = dirname(__DIR__, 2) . '/storage/uploads';
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new HttpException(500, 'No se pudo preparar el directorio de archivos');
            }
            $dest = 'cv_' . bin2hex(random_bytes(12)) . '.pdf';
            if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $dest)) {
                throw new HttpException(500, 'No se pudo guardar el archivo PDF');
            }
            return $dest;
        };

        try {
            $id = $this->postulaciones->crear($out, $guardar);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') throw new HttpException(409, 'Ya tienes una postulación activa para esta vacante');
            throw $e;
        }
        $this->json($this->postulaciones->buscar($id), 201);
    }

    public function destroy(string $id): void
    {
        $p = $this->postulaciones->buscar((int) $id) ?? throw new HttpException(404, 'Postulación no encontrada');
        if ($p['estado'] !== 'Pendiente') {
            throw new HttpException(422, 'Solo se pueden retirar postulaciones en estado Pendiente');
        }
        $this->postulaciones->cancelar((int) $id);
        $this->json($this->postulaciones->buscar((int) $id));
    }

    public function cv(string $id): void
    {
        $p = $this->postulaciones->buscar((int) $id) ?? throw new HttpException(404, 'Postulación no encontrada');
        if (!$p['tieneCv']) throw new HttpException(404, 'Este registro no tiene un PDF adjunto');
        $abs = $this->postulaciones->rutaAbsoluta($p['cvRuta']);
        if (!is_file($abs)) throw new HttpException(404, 'Archivo PDF no encontrado');

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $p['cvNombre']) . '"');
        header('Content-Length: ' . filesize($abs));
        readfile($abs);
    }

    /** Pura (sin BD): valida campos y PDF subido; llena $out listo para guardar. */
    public static function validar(array $in, array $file, ?array &$out = null): array
    {
        $e = [];
        $out = [];
        $id = function (string $k) use (&$e, $in): ?int {
            $n = filter_var($in[$k] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($n === false) { $e[$k] = 'Obligatorio'; return null; }
            return $n;
        };

        $estId = $id('estudianteId');
        $vacId = $id('vacanteId');
        $tel = trim((string) ($in['telefonoContacto'] ?? ''));
        if (!preg_match('/^09\d{8}$/', $tel)) $e['telefonoContacto'] = 'Formato 09XXXXXXXX';

        $carta = trim((string) ($in['cartaMotivacion'] ?? ''));
        if (mb_strlen($carta) > 1000) $e['cartaMotivacion'] = 'Máximo 1000 caracteres';

        if (!filter_var($in['compromiso'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $e['compromiso'] = 'Debes aceptar el compromiso de requisitos y disponibilidad';
        }

        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $size = (int) ($file['size'] ?? 0);
        $name = trim((string) ($file['name'] ?? ''));
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($err !== UPLOAD_ERR_OK || $name === '') {
            $e['curriculum'] = 'Adjunta tu CV en formato PDF';
        } elseif ($size <= 0 || $size > self::MAX_PDF_BYTES) {
            $e['curriculum'] = 'El PDF debe pesar máximo 5 MB';
        } elseif (!str_ends_with(strtolower($name), '.pdf') || ($tmp !== '' && is_file($tmp) && file_get_contents($tmp, false, null, 0, 5) !== '%PDF-')) {
            $e['curriculum'] = 'Solo se permiten archivos PDF válidos';
        }

        if (!$e) {
            $out = [
                'estudiante_id' => $estId,
                'vacante_id' => $vacId,
                'telefono_contacto' => $tel,
                'carta_motivacion' => $carta,
                'cv_nombre' => mb_substr(basename($name), 0, 180),
            ];
        }
        return $e;
    }
}
