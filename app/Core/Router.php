<?php
declare(strict_types=1);
namespace App\Core;

final class Router
{
    private array $rutas = [];

    public function add(string $metodo, string $patron, array $handler): void
    {
        $re = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $patron) . '$#';
        $this->rutas[] = [$metodo, $re, $handler];
    }

    public function dispatch(string $metodo, string $uri): void
    {
        $path = rtrim((string) parse_url($uri, PHP_URL_PATH), '/') ?: '/';
        $permitido = false;
        foreach ($this->rutas as [$m, $re, [$clase, $accion]]) {
            if (!preg_match($re, $path, $p)) continue;
            if ($m !== $metodo) { $permitido = true; continue; }
            $args = array_filter($p, 'is_string', ARRAY_FILTER_USE_KEY);
            (new $clase())->$accion(...$args);
            return;
        }
        throw $permitido ? new HttpException(405, 'Método no permitido') : new HttpException(404, 'Ruta no encontrada');
    }
}
