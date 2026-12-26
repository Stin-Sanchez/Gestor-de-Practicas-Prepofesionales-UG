<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class CatalogoRepository
{
    private readonly \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::pdo();
    }

    public function todos(): array
    {
        $q = fn(string $sql) => $this->db->query($sql)->fetchAll();
        return [
            'carreras' => array_map(fn($c) => ['id' => (int) $c['id'], 'nombre' => $c['nombre'], 'facultad' => $c['facultad']],
                $q('SELECT c.id, c.nombre, f.nombre AS facultad FROM carreras c JOIN facultades f ON f.id = c.facultad_id ORDER BY c.nombre')),
            'ciudades' => $q('SELECT id, nombre FROM ciudades ORDER BY id'),
            'empresas' => $q('SELECT id, nombre FROM empresas ORDER BY nombre'),
        ];
    }
}
