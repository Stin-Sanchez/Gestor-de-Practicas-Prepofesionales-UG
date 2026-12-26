<?php
declare(strict_types=1);
namespace App\Core;

abstract class Controller
{
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    protected function body(): array
    {
        $d = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($d)) throw new HttpException(400, 'El cuerpo debe ser JSON válido');
        return $d;
    }
}
