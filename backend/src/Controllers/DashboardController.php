<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Repositories\TicketRepository;
use App\Repositories\TecnicoRepository;
use App\Services\TecnicoService;

class DashboardController extends Controller
{
    private TicketRepository $ticketRepo;
    private TecnicoRepository $tecnicoRepo;

    public function __construct(TicketRepository $ticketRepository, TecnicoRepository $tecnicoRepository)
    {
        $this->ticketRepo = $ticketRepository;
        $this->tecnicoRepo = $tecnicoRepository;
    }

    public function indicadores(Request $request): array
    {
        $abiertos = $this->ticketRepo->countPorEstado('ABIERTO');
        $enCurso = $this->ticketRepo->countPorEstado('EN CURSO');
        $cerrados = $this->ticketRepo->countPorEstado('CERRADO');
        $total = $this->ticketRepo->countAbiertosEnCurso() + $cerrados;

        $alta = $this->ticketRepo->countPorPrioridad('Alta');
        $media = $this->ticketRepo->countPorPrioridad('Media');
        $baja = $this->ticketRepo->countPorPrioridad('Baja');

        $vencidos = $this->ticketRepo->countVencidos();
        $porVencer = count($this->ticketRepo->getPorVencer(2));

        return [
            'error' => false,
            'data' => [
                'total' => $total,
                'por_estado' => [
                    'ABIERTO' => $abiertos,
                    'EN CURSO' => $enCurso,
                    'CERRADO' => $cerrados,
                ],
                'por_prioridad' => [
                    'Alta' => $alta,
                    'Media' => $media,
                    'Baja' => $baja,
                ],
                'sla' => [
                    'vencidos' => $vencidos,
                    'por_vencer' => $porVencer,
                ],
            ],
        ];
    }

    public function tecnicosCarga(Request $request): array
    {
        $tecnicos = (new TecnicoService($this->tecnicoRepo))->listarActivosConCarga();
        return ['error' => false, 'data' => $tecnicos];
    }
}
