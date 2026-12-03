<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Repositories\TecnicoRepository;
use App\Services\TecnicoService;

class TecnicoController extends Controller
{
    private TecnicoService $tecnicoService;

    public function __construct(TecnicoRepository $tecnicoRepository)
    {
        $this->tecnicoService = new TecnicoService($tecnicoRepository);
    }

    public function index(Request $request): array
    {
        $tecnicos = $this->tecnicoService->listarActivosConCarga();
        return ['error' => false, 'data' => $tecnicos];
    }

    public function sugerir(Request $request): array
    {
        $sugerencia = $this->tecnicoService->sugerirMenorCarga();
        return ['error' => false, 'data' => $sugerencia];
    }
}
