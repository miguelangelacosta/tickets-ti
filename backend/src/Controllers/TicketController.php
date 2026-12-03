<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Config\App;
use App\Repositories\CategoriaRepository;
use App\Repositories\ConsecutivoRepository;
use App\Repositories\TicketHistorialRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TecnicoRepository;
use App\Repositories\UsuarioRepository;
use App\Services\TicketService;
use RuntimeException;

class TicketController extends Controller
{
    private TicketService $ticketService;
    private TicketRepository $ticketRepo;

    public function __construct(
        TicketRepository $ticketRepository,
        UsuarioRepository $usuarioRepository,
        CategoriaRepository $categoriaRepository,
        TecnicoRepository $tecnicoRepository,
        ConsecutivoRepository $consecutivoRepository,
        TicketHistorialRepository $historialRepository
    ) {
        $this->ticketRepo = $ticketRepository;
        $this->ticketService = new TicketService(
            $ticketRepository,
            $usuarioRepository,
            $categoriaRepository,
            $tecnicoRepository,
            $consecutivoRepository,
            $historialRepository
        );
    }

    public function index(Request $request): array
    {
        $filtros = [];

        if ($request->getQuery('estado') !== null) {
            $filtros['estado'] = $request->getQuery('estado');
        }
        if ($request->getQuery('prioridad') !== null) {
            $filtros['prioridad'] = $request->getQuery('prioridad');
        }
        if ($request->getQuery('tecnico') !== null) {
            $filtros['tecnico'] = $request->getQuery('tecnico');
        }
        if ($request->getQuery('tecnico_id') !== null) {
            $filtros['tecnico_id'] = $request->getQuery('tecnico_id');
        }
        if ($request->getQuery('usuario_codigo') !== null) {
            $filtros['usuario_codigo'] = $request->getQuery('usuario_codigo');
        }
        if ($request->getQuery('q') !== null) {
            $filtros['q'] = $request->getQuery('q');
        }
        if ($request->getQuery('vencido') !== null) {
            $filtros['vencido'] = true;
        }
        if ($request->getQuery('por_vencer') !== null) {
            $filtros['por_vencer'] = true;
        }

        $page     = max(1, (int)($request->getQuery('page', 1)));
        $perPage  = max(1, min(100, (int)($request->getQuery('per_page', 10))));
        $filtros['page']     = $page;
        $filtros['per_page'] = $perPage;

        $resultado = $this->ticketRepo->getAll($filtros);

        return [
            'error' => false,
            'data'  => array_map(fn($t) => $t->toArray(), $resultado['data']),
            'meta'  => [
                'page'      => $page,
                'per_page'  => $perPage,
                'total'     => $resultado['total'],
            ],
        ];
    }

    public function show(Request $request, string $numero): array|\App\Core\Response
    {
        $ticket = $this->ticketRepo->getByNumero($numero);
        if ($ticket === null) {
            return Response::json(['error' => true, 'message' => 'Ticket no encontrado', 'code' => 404], 404);
        }

        $historial = $this->ticketRepo->getHistorial($numero);
        return [
            'error' => false,
            'data'  => [
                'ticket'   => $ticket->toArray(),
                'historial' => array_map(fn($h) => $h->toArray(), $historial),
            ],
        ];
    }

    private function successData(array $data, int $httpCode = 200): \App\Core\Response
    {
        return Response::json(['error' => false, 'data' => $data], $httpCode);
    }

    public function store(Request $request): array|\App\Core\Response
    {
        $body = $request->allBody();

        $requeridos = ['usuario_codigo', 'categoria_id', 'prioridad', 'titulo', 'descripcion'];
        $fields     = [];
        foreach ($requeridos as $campo) {
            if (!isset($body[$campo]) || $body[$campo] === '') {
                $fields[$campo] = 'Campo requerido';
            }
        }
        if (!empty($fields)) {
            return Response::json([
                'error'   => true,
                'message' => 'Campos requeridos faltantes o vacíos',
                'code'    => 422,
                'fields'  => $fields,
            ], 422);
        }

        $descripcion = trim($body['descripcion'] ?? '');
        if (strlen($descripcion) < 20 || strlen($descripcion) > 1000) {
            return Response::json([
                'error'   => true,
                'message' => 'La descripción debe tener entre 20 y 1000 caracteres',
                'code'    => 422,
                'fields'  => ['descripcion' => 'Longitud inválida (20-1000 caracteres)'],
            ], 422);
        }

        $tecnicoResponsableId = isset($body['tecnico_responsable_id']) ? (int)$body['tecnico_responsable_id'] : null;

        try {
            $resultado = $this->ticketService->crearTicket($body, $tecnicoResponsableId);
            return $this->successData($resultado, 201);
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            if ($code === 409) {
                return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 409], 409);
            }
            if ($code === 404) {
                return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 404], 404);
            }
            return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 422], 422);
        }
    }

    public function updateEstado(Request $request, string $numero): array|\App\Core\Response
    {
        $body = $request->allBody();

        if (!isset($body['estado']) || $body['estado'] === '') {
            return Response::json([
                'error'   => true,
                'message' => 'Campo requerido: estado',
                'code'    => 422,
                'fields'  => ['estado' => 'requerido'],
            ], 422);
        }

        $estadoNuevo = $body['estado'];
        $solucion    = $body['solucion'] ?? null;
        $observacion = $body['observacion'] ?? null;
        $tecnicoResponsableId = isset($body['tecnico_responsable_id']) ? (int)$body['tecnico_responsable_id'] : null;

        try {
            $resultado = $this->ticketService->cambiarEstado(
                $numero,
                $estadoNuevo,
                $solucion,
                $observacion,
                $tecnicoResponsableId
            );
            return $this->successData($resultado, 200);
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            if ($code === 409) {
                return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 409], 409);
            }
            if ($code === 404) {
                return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 404], 404);
            }
            if ($code === 400 || $code === 422) {
                return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 422], 422);
            }
            return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 422], 422);
        }
    }

    public function updateTecnico(Request $request, string $numero): array|\App\Core\Response
    {
        $body = $request->allBody();

        if (!isset($body['tecnico_id'])) {
            return Response::json([
                'error'   => true,
                'message' => 'Campo requerido: tecnico_id',
                'code'    => 422,
                'fields'  => ['tecnico_id' => 'requerido'],
            ], 422);
        }

        $tecnicoId = (int)$body['tecnico_id'];
        $observacion = $body['observacion'] ?? null;
        $tecnicoResponsableId = isset($body['tecnico_responsable_id']) ? (int)$body['tecnico_responsable_id'] : null;

        try {
            $resultado = $this->ticketService->reasignarTecnico(
                $numero,
                $tecnicoId,
                $observacion,
                $tecnicoResponsableId
            );
            return $this->successData($resultado, 200);
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            if ($code === 409) {
                return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 409], 409);
            }
            if ($code === 404) {
                return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 404], 404);
            }
            return Response::json(['error' => true, 'message' => $e->getMessage(), 'code' => 422], 422);
        }
    }

    public function update(Request $request, string $numero): array|\App\Core\Response
    {
        $ticket = $this->ticketRepo->getByNumero($numero);
        if ($ticket === null) {
            return Response::json(['error' => true, 'message' => 'Ticket no encontrado', 'code' => 404], 404);
        }

        if ($ticket->estado === App::ESTADO_CERRADO) {
            return Response::json([
                'error'   => true,
                'message' => 'No se puede editar un ticket cerrado',
                'code'    => 409,
            ], 409);
        }

        $body = $request->allBody();
        $permitidos = ['titulo', 'descripcion', 'prioridad', 'categoria_id'];
        $data = [];
        foreach ($permitidos as $campo) {
            if (isset($body[$campo])) {
                $data[$campo] = $body[$campo];
            }
        }

        if (empty($data)) {
            return Response::json([
                'error'   => true,
                'message' => 'No se proporcionaron campos para actualizar',
                'code'    => 422,
            ], 422);
        }

        if (isset($data['categoria_id'])) {
            $categoria = $this->ticketRepo->getCategoriaById((int)$data['categoria_id']);
            if ($categoria === null) {
                return Response::json([
                    'error'   => true,
                    'message' => 'Categoría no encontrada o inactiva',
                    'code'    => 404,
                ], 404);
            }
        }

        if (isset($data['prioridad'])) {
            if (!in_array($data['prioridad'], [App::PRIORIDAD_ALTA, App::PRIORIDAD_MEDIA, App::PRIORIDAD_BAJA], true)) {
                return Response::json([
                    'error'   => true,
                    'message' => 'Prioridad inválida',
                    'code'    => 400,
                ], 400);
            }
        }

        try {
            $this->ticketRepo->update($numero, $data);
            $ticket = $this->ticketRepo->getByNumero($numero);
            return [
                'error' => false,
                'data'  => [
                    'ticket'   => $ticket->toArray(),
                    'historial' => array_map(fn($h) => $h->toArray(), $this->ticketRepo->getHistorial($numero)),
                ],
            ];
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            return Response::json([
                'error'   => true,
                'message' => $e->getMessage(),
                'code'    => $code === 0 ? 500 : $code,
            ], $code === 0 ? 500 : $code);
        }
    }

    public function destroy(Request $request, string $numero): array|\App\Core\Response
    {
        $ticket = $this->ticketRepo->getByNumero($numero);
        if ($ticket === null) {
            return Response::json(['error' => true, 'message' => 'Ticket no encontrado', 'code' => 404], 404);
        }

        if ($ticket->estado !== App::ESTADO_CERRADO) {
            return Response::json([
                'error'   => true,
                'message' => 'Solo se pueden eliminar tickets cerrados',
                'code'    => 409,
            ], 409);
        }

        try {
            $this->ticketRepo->delete($numero);
            return [
                'error' => false,
                'data'  => ['numero' => $numero, 'mensaje' => 'Ticket eliminado correctamente'],
            ];
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            return Response::json([
                'error'   => true,
                'message' => $e->getMessage(),
                'code'    => $code === 0 ? 500 : $code,
            ], $code === 0 ? 500 : $code);
        }
    }
}
