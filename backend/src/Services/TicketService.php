<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\App;
use App\Core\Repository;
use App\Models\Ticket;
use App\Config\Database;
use App\Repositories\CategoriaRepository;
use App\Repositories\ConsecutivoRepository;
use App\Repositories\TicketHistorialRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UsuarioRepository;
use App\Repositories\TecnicoRepository;
use PDO;
use RuntimeException;

class TicketService
{
    private TicketRepository $ticketRepo;
    private UsuarioRepository $usuarioRepo;
    private CategoriaRepository $categoriaRepo;
    private TecnicoRepository $tecnicoRepo;
    private ConsecutivoRepository $consecutivoRepo;
    private TicketHistorialRepository $historialRepo;
    private \PDO $db;

    public function __construct(
        TicketRepository $ticketRepository,
        UsuarioRepository $usuarioRepository,
        CategoriaRepository $categoriaRepository,
        TecnicoRepository $tecnicoRepository,
        ConsecutivoRepository $consecutivoRepository,
        TicketHistorialRepository $historialRepository
    ) {
        $this->ticketRepo = $ticketRepository;
        $this->usuarioRepo = $usuarioRepository;
        $this->categoriaRepo = $categoriaRepository;
        $this->tecnicoRepo = $tecnicoRepository;
        $this->consecutivoRepo = $consecutivoRepository;
        $this->historialRepo = $historialRepository;
        $this->db = Database::getConnection();
    }

    public function crearTicket(array $datos, ?int $tecnicoResponsableId = null): array
    {
        $usuarioCodigo = trim($datos['usuario_codigo'] ?? '');
        if (!preg_match('/^[A-Z]+-\d{3}$/', $usuarioCodigo)) {
            throw new RuntimeException(
                'El código de usuario tiene un formato inválido. Use el formato EMP-001 (letras, guión y 3 dígitos).',
                400
            );
        }

        $usuario = $this->usuarioRepo->getByCodigo($usuarioCodigo);
        if ($usuario === null) {
            throw new RuntimeException('Usuario no encontrado', 404);
        }
        if (!$usuario->activo) {
            throw new RuntimeException('El usuario está inactivo', 400);
        }

        $categoria = $this->categoriaRepo->getById((int)$datos['categoria_id']);
        if ($categoria === null) {
            throw new RuntimeException('Categoría no encontrada o inactiva', 404);
        }

        $prioridad = $datos['prioridad'] ?? App::PRIORIDAD_MEDIA;
        if (!in_array($prioridad, [App::PRIORIDAD_ALTA, App::PRIORIDAD_MEDIA, App::PRIORIDAD_BAJA], true)) {
            throw new RuntimeException('Prioridad inválida', 400);
        }

        $descripcion = trim($datos['descripcion'] ?? '');
        if (strlen($descripcion) < 20 || strlen($descripcion) > 1000) {
            throw new RuntimeException(
                'La descripción debe tener entre 20 y 1000 caracteres',
                422
            );
        }

        $fechaCreacion = date('Y-m-d H:i:s');
        $fechaLimite = (new SlaService())->calcularFechaLimite($prioridad, $fechaCreacion);
        $anio = (int)date('Y', strtotime($fechaCreacion));

        $this->db->beginTransaction();
        try {
            // Bloqueo de fila para evitar carreras en la generación del consecutivo
            $numeroSecuencia = $this->consecutivoRepo->lockAndIncrement($anio);
            $numero = sprintf('TK-%04d-%06d', $anio, $numeroSecuencia);

            $tecnicoId = $datos['tecnico_id'] ?? null;

            if ($tecnicoId !== null) {
                $tecnico = $this->tecnicoRepo->getById($tecnicoId);
                if ($tecnico === null) {
                    throw new RuntimeException('Técnico no encontrado o inactivo', 404);
                }
                $carga = $this->ticketRepo->countAbiertosPorTecnico($tecnicoId);
                if ($carga >= App::MAX_TICKETS_POR_TECNICO) {
                    throw new RuntimeException(
                        sprintf('El técnico ya tiene %d tickets abiertos/en curso (máximo %d)', $carga, App::MAX_TICKETS_POR_TECNICO),
                        409
                    );
                }
            }

            $this->ticketRepo->insert([
                'numero' => $numero,
                'usuario_codigo' => $datos['usuario_codigo'],
                'categoria_id' => $categoria->id,
                'tecnico_id' => $tecnicoId,
                'estado' => App::ESTADO_ABIERTO,
                'prioridad' => $prioridad,
                'titulo' => $datos['titulo'],
                'descripcion' => $datos['descripcion'],
                'fecha_creacion' => $fechaCreacion,
                'fecha_limite_sla' => $fechaLimite,
            ]);

            $this->historialRepo->insert([
                'ticket_numero' => $numero,
                'estado_nuevo' => App::ESTADO_ABIERTO,
                'observacion' => 'Ticket creado',
                'tecnico_id' => $tecnicoResponsableId,
                'tipo_cambio' => App::TIPO_CAMBIO_CREACION,
            ]);

            if ($tecnicoId !== null) {
                $tecnico = $this->tecnicoRepo->getById($tecnicoId);
                if ($tecnico === null) {
                    throw new RuntimeException('Técnico no encontrado', 404);
                }
                $this->historialRepo->insert([
                    'ticket_numero' => $numero,
                    'estado_anterior' => null,
                    'estado_nuevo' => App::ESTADO_ABIERTO,
                    'observacion' => 'Asignado a técnico al crear',
                    'tecnico_id' => $tecnicoResponsableId,
                    'tipo_cambio' => App::TIPO_CAMBIO_ASIGNACION,
                ]);
            }

            $this->db->commit();

            $ticket = $this->ticketRepo->getByNumero($numero);
            return ['ticket' => $ticket, 'historial' => $this->ticketRepo->getHistorial($numero)];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cambiarEstado(
        string $numero,
        string $estadoNuevo,
        ?string $solucion,
        ?string $observacion,
        ?int $tecnicoResponsableId = null
    ): array {
        $ticket = $this->ticketRepo->getByNumero($numero);
        if ($ticket === null) {
            throw new RuntimeException('Ticket no encontrado', 404);
        }

        $estadoActual = $ticket->estado;

        $permitidas = App::TRANSICIONES_VALIDAS[$estadoActual] ?? [];
        if (!in_array($estadoNuevo, $permitidas, true)) {
            throw new RuntimeException(
                sprintf('No se puede pasar de %s a %s', $estadoActual, $estadoNuevo),
                409
            );
        }

        if ($estadoNuevo === App::ESTADO_CERRADO) {
            if (trim($solucion ?? '') === '') {
                throw new RuntimeException('Se requiere solución para cerrar el ticket', 422);
            }
        }

        $fechaCierre = null;
        if ($estadoNuevo === App::ESTADO_CERRADO) {
            $fechaCierre = date('Y-m-d H:i:s');
        }

        $this->db->beginTransaction();
        try {
            $this->ticketRepo->updateEstado($numero, $estadoNuevo, $solucion, $fechaCierre);

            $this->historialRepo->insert([
                'ticket_numero' => $numero,
                'estado_anterior' => $estadoActual,
                'estado_nuevo' => $estadoNuevo,
                'observacion' => $observacion ?? null,
                'tecnico_id' => $tecnicoResponsableId,
                'tipo_cambio' => App::TIPO_CAMBIO_ESTADO,
            ]);

            $this->db->commit();

            $ticket = $this->ticketRepo->getByNumero($numero);
            return ['ticket' => $ticket, 'historial' => $this->ticketRepo->getHistorial($numero)];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function reasignarTecnico(
        string $numero,
        int $tecnicoId,
        ?string $observacion,
        ?int $tecnicoResponsableId = null
    ): array {
        $ticket = $this->ticketRepo->getByNumero($numero);
        if ($ticket === null) {
            throw new RuntimeException('Ticket no encontrado', 404);
        }

        if ($ticket->estado === App::ESTADO_CERRADO) {
            throw new RuntimeException('No se puede reasignar un ticket cerrado', 409);
        }

        $tecnico = $this->tecnicoRepo->getById($tecnicoId);
        if ($tecnico === null) {
            throw new RuntimeException('Técnico no encontrado o inactivo', 404);
        }

        $carga = $this->ticketRepo->countAbiertosPorTecnico($tecnicoId);
        if ($carga >= App::MAX_TICKETS_POR_TECNICO) {
            throw new RuntimeException(
                sprintf('El técnico ya tiene %d tickets abiertos/en curso (máximo %d)', $carga, App::MAX_TICKETS_POR_TECNICO),
                409
            );
        }

        $this->db->beginTransaction();
        try {
            $this->ticketRepo->updateTecnico($numero, $tecnicoId);

            $this->historialRepo->insert([
                'ticket_numero' => $numero,
                'estado_anterior' => null,
                'estado_nuevo' => null,
                'observacion' => $observacion ?? 'Reasignado de técnico',
                'tecnico_id' => $tecnicoResponsableId,
                'tipo_cambio' => App::TIPO_CAMBIO_ASIGNACION,
            ]);

            $this->db->commit();

            $ticket = $this->ticketRepo->getByNumero($numero);
            return ['ticket' => $ticket, 'historial' => $this->ticketRepo->getHistorial($numero)];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
