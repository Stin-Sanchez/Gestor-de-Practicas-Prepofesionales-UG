<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\CatalogoRepository;

final class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoRepository $catalogos = new CatalogoRepository())
    {
    }

    public function index(): void
    {
        $this->json($this->catalogos->todos());
    }
}
