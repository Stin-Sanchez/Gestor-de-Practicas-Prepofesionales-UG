<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\{AsignacionController, CatalogoController, EstudianteController, MaestroController, PostulacionController, ReasignacionController, VacanteController};
use App\Core\{HttpException, Router};

header('Content-Type: application/json; charset=utf-8');

$r = new Router();
$r->add('GET',    '/api/catalogos',                      [CatalogoController::class, 'index']);
$r->add('GET',    '/api/maestros/{catalogo}',            [MaestroController::class, 'index']);
$r->add('POST',   '/api/maestros/{catalogo}',            [MaestroController::class, 'store']);
$r->add('PUT',    '/api/maestros/{catalogo}/{id}',       [MaestroController::class, 'update']);
$r->add('PATCH',  '/api/maestros/{catalogo}/{id}',       [MaestroController::class, 'estado']);
$r->add('DELETE', '/api/maestros/{catalogo}/{id}',       [MaestroController::class, 'estado']);
$r->add('GET',    '/api/estudiantes',                    [EstudianteController::class, 'index']);
$r->add('POST',   '/api/estudiantes',                    [EstudianteController::class, 'store']);
$r->add('GET',    '/api/estudiantes/{id}',               [EstudianteController::class, 'show']);
$r->add('PUT',    '/api/estudiantes/{id}',               [EstudianteController::class, 'update']);
$r->add('DELETE', '/api/estudiantes/{id}',               [EstudianteController::class, 'destroy']);
$r->add('GET',    '/api/vacantes',                       [VacanteController::class, 'index']);
$r->add('POST',   '/api/vacantes',                       [VacanteController::class, 'store']);
$r->add('PUT',    '/api/vacantes/{id}',                  [VacanteController::class, 'update']);
$r->add('PATCH',  '/api/vacantes/{id}',                  [VacanteController::class, 'estado']);
$r->add('DELETE', '/api/vacantes/{id}',                  [VacanteController::class, 'estado']);
$r->add('GET',    '/api/postulaciones',                  [PostulacionController::class, 'index']);
$r->add('POST',   '/api/postulaciones',                  [PostulacionController::class, 'store']);
$r->add('DELETE', '/api/postulaciones/{id}',             [PostulacionController::class, 'destroy']);
$r->add('GET',    '/api/postulaciones/{id}/cv',          [PostulacionController::class, 'cv']);
$r->add('GET',    '/api/asignaciones',                   [AsignacionController::class, 'index']);
$r->add('POST',   '/api/asignaciones',                   [AsignacionController::class, 'store']);
$r->add('PUT',    '/api/asignaciones/{id}',              [AsignacionController::class, 'update']);
$r->add('POST',   '/api/asignaciones/{id}/horas',        [AsignacionController::class, 'horas']);
$r->add('GET',    '/api/reasignaciones',                 [ReasignacionController::class, 'index']);
$r->add('POST',   '/api/reasignaciones',                 [ReasignacionController::class, 'store']);
$r->add('PATCH',  '/api/reasignaciones/{id}',            [ReasignacionController::class, 'resolver']);
$r->add('GET',    '/api/reasignaciones/{id}/evidencia',  [ReasignacionController::class, 'evidencia']);

try {
    $r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (HttpException $e) {
    http_response_code($e->status);
    echo json_encode(['error' => $e->getMessage(), 'detalles' => $e->detalles], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    $ref = 'ERR-' . strtoupper(bin2hex(random_bytes(3)));
    error_log("[$ref] " . $e);

    $sqlState = $e instanceof PDOException ? (string) $e->getCode() : '';
    if (in_array($sqlState, ['42P01', '42703'], true)) {
        http_response_code(503);
        echo json_encode([
            'error' => 'La base de datos tiene una actualización de esquema pendiente.',
            'accion' => 'Ejecute la migración del sistema (database/migrate.php) y pulse Reintentar.',
            'referencia' => $ref,
        ], JSON_UNESCAPED_UNICODE);
    } elseif (in_array($sqlState, ['08001', '08003', '08006', '57P03'], true)) {
        http_response_code(503);
        echo json_encode([
            'error' => 'No hay conexión con la base de datos en este momento.',
            'accion' => 'Espere unos segundos y pulse Reintentar.',
            'referencia' => $ref,
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode([
            'error' => 'Ocurrió un error interno inesperado al procesar la solicitud.',
            'accion' => 'Intente nuevamente o comparta el código de referencia con soporte.',
            'referencia' => $ref,
        ], JSON_UNESCAPED_UNICODE);
    }
}
