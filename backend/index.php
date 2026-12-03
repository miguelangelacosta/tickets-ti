<?php
declare(strict_types=1);

mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');

/**
 * Front Controller - Sistema de Gestión de Tickets TI
 * Punto de entrada único para la SPA y la API REST.
 */

// --- Carga de variables de entorno desde .env ---
function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (str_starts_with($line, '#') || str_starts_with($line, ';')) {
            continue;
        }
        if (strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // Quitar comillas si las hay
        $value = trim($value, '"\'');
        if (!isset($_ENV[$key]) && !getenv($key)) {
            putenv(sprintf('%s=%s', $key, $value));
            $_ENV[$key] = $value;
        }
    }
}

loadEnv(__DIR__ . '/../.env');

// --- Autoloader simple PSR-4 ---
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/src/';
    $len = strlen($prefix);

    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\ApiKeyMiddleware;

use function App\Config\env;

// Cargar funciones auxiliares (no clases, por lo que el autoloader PSR-4 no las cubre)
require __DIR__ . '/src/Config/env.php';

// --- Inicialización ---
$request = Request::createFromGlobals();
$router  = new Router();
$apiKey  = env('API_KEY', '');

// Middleware de API Key solo para rutas /api/
$apiMiddleware = new ApiKeyMiddleware($apiKey);

// --- Inyección de dependencias (instanciar repositorios y servicios) ---
$usuarioRepo      = new App\Repositories\UsuarioRepository();
$categoriaRepo    = new App\Repositories\CategoriaRepository();
$tecnicoRepo      = new App\Repositories\TecnicoRepository();
$consecutivoRepo  = new App\Repositories\ConsecutivoRepository();
$ticketRepo       = new App\Repositories\TicketRepository();
$historialRepo    = new App\Repositories\TicketHistorialRepository();

$usuarioService   = new App\Services\UsuarioService($usuarioRepo);
$tecnicoService   = new App\Services\TecnicoService($tecnicoRepo);
$slaService       = new App\Services\SlaService();
$historialService = new App\Services\HistorialService($historialRepo);
$ticketService    = new App\Services\TicketService(
    $ticketRepo, $usuarioRepo, $categoriaRepo, $tecnicoRepo,
    $consecutivoRepo, $historialRepo
);

// Controladores con dependencias inyectadas
$ticketController      = new App\Controllers\TicketController($ticketRepo, $usuarioRepo, $categoriaRepo, $tecnicoRepo, $consecutivoRepo, $historialRepo);
$usuarioController     = new App\Controllers\UsuarioController($usuarioRepo);
$tecnicoController     = new App\Controllers\TecnicoController($tecnicoRepo);
$categoriaController   = new App\Controllers\CategoriaController($categoriaRepo);
$dashboardController   = new App\Controllers\DashboardController($ticketRepo, $tecnicoRepo);

// Rutas API REST
$router->get('/api/tickets',           [$ticketController,      'index']);
$router->get('/api/tickets/{numero}',  [$ticketController,      'show']);
$router->post('/api/tickets',          [$ticketController,      'store']);
$router->put('/api/tickets/{numero}',  [$ticketController,      'update']);
$router->delete('/api/tickets/{numero}', [$ticketController,   'destroy']);
$router->patch('/api/tickets/{numero}/estado', [$ticketController, 'updateEstado']);
$router->patch('/api/tickets/{numero}/tecnico',[$ticketController, 'updateTecnico']);

$router->get('/api/usuarios/{codigo}', [$usuarioController,     'show']);

$router->get('/api/categorias',        [$categoriaController,   'index']);

$router->get('/api/tecnicos',          [$tecnicoController,     'index']);
$router->get('/api/tecnicos/sugerir',  [$tecnicoController,     'sugerir']);

$router->get('/api/dashboard/indicadores',         [$dashboardController, 'indicadores']);
$router->get('/api/dashboard/tecnicos-carga',      [$dashboardController, 'tecnicosCarga']);

// --- Despacho ---
try {
    // Aplicar middleware API key si es ruta de API
    $uri = $request->getUri();

    // Quitar prefijo del subdirectorio del proyecto (ej. /tickets-ti/)
    $uri = preg_replace('#^/tickets-ti#', '', $uri);
    if ($uri === '') {
        $uri = '/';
    }

    // Cuando se accede directamente a index.php (mod_rewrite no activo),
    // quitar el prefijo hasta /index.php/ para que las rutas coincidan
    if (preg_match('#/index\.php/(.*)#', $uri, $m)) {
        $uri = '/' . $m[1];
    }

    if (str_starts_with($uri, '/api/')) {
        $apiMiddleware->handle($request);
    }

    $route = $router->dispatch($request->getMethod(), $uri);

    if ($route === null) {
        if (str_starts_with($uri, '/api/')) {
            Response::json(['error' => true, 'message' => 'Endpoint no encontrado', 'code' => 404], 404)->send();
        } else {
            // SPA: servir aplicación de una sola página inyectando la API Key de forma segura
            $spaFile = __DIR__ . '/../frontend/index.html';
            if (is_file($spaFile)) {
                $html = file_get_contents($spaFile);
                $html = str_replace('{{API_KEY}}', htmlspecialchars($apiKey ?? '', ENT_QUOTES, 'UTF-8'), $html);
                header('Content-Type: text/html; charset=utf-8');
                echo $html;
            } else {
                Response::json(['error' => true, 'message' => 'Recurso no encontrado', 'code' => 404], 404)->send();
            }
        }
        exit;
    }

    [$controller, $method] = $route[0];

    // Obtener parámetros de la ruta (ej. {numero}, {codigo})
    $params = $router->getLastParams();

    // Ejecutar método del controlador
    $result = $controller->$method($request, ...array_values($params));

    if ($result instanceof Response) {
        $result->send();
    } elseif (is_array($result) || $result === null) {
        Response::json($result ?? [], 200)->send();
    } else {
        echo $result;
    }

} catch (Throwable $e) {
    // No exponer trazas ni detalles internos al cliente
    error_log(sprintf('Error no controlado: %s en %s:%d', $e->getMessage(), $e->getFile(), $e->getLine()));
    Response::json(['error' => true, 'message' => 'Error interno del servidor', 'code' => 500], 500)->send();
}