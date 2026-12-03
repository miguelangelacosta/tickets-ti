<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\TicketHistorialRepository;

class HistorialService
{
    private TicketHistorialRepository $historialRepo;

    public function __construct(TicketHistorialRepository $historialRepository)
    {
        $this->historialRepo = $historialRepository;
    }

    public function registrar(array $data): int
    {
        return $this->historialRepo->insert($data);
    }
}