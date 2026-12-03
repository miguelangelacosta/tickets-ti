<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\CategoriaRepository;

class CategoriaController extends Controller
{
    private CategoriaRepository $categoriaRepo;

    public function __construct(CategoriaRepository $categoriaRepository)
    {
        $this->categoriaRepo = $categoriaRepository;
    }

    public function index(Request $request): array
    {
        $categorias = $this->categoriaRepo->getAllActivos();
        return [
            'error' => false,
            'data'  => array_map(fn($c) => $c->toArray(), $categorias),
        ];
    }
}
