<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\{CatalogoController, EstudianteController};
use App\Core\{HttpException, Router};

header('Content-Type: application/json; charset=utf-8');

$r = new Router();
$r->add('GET',    '/api/catalogos',        [CatalogoController::class, 'index']);
$r->add('GET',    '/api/estudiantes',      [EstudianteController::class, 'index']);
$r->add('POST',   '/api/estudiantes',      [EstudianteController::class, 'store']);
$r->add('GET',    '/api/estudiantes/{id}', [EstudianteController::class, 'show']);
$r->add('PUT',    '/api/estudiantes/{id}', [EstudianteController::class, 'update']);
$r->add('DELETE', '/api/estudiantes/{id}', [EstudianteController::class, 'destroy']);

try {
    $r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (HttpException $e) {
    http_response_code($e->status);
    echo json_encode(['error' => $e->getMessage(), 'detalles' => $e->detalles], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}
