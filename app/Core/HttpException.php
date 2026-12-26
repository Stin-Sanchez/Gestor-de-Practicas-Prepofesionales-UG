<?php
declare(strict_types=1);
namespace App\Core;

final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $msg, public readonly array $detalles = [])
    {
        parent::__construct($msg);
    }
}
