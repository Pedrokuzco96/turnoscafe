<?php
declare(strict_types=1);

/**
 * Front controller: todas las peticiones entran por aquí (index.php?r=ruta).
 * Funciona en cualquier hosting con PHP sin necesidad de reglas de reescritura.
 */

require __DIR__ . '/../src/bootstrap.php';

use TurnosCafe\Auth;
use TurnosCafe\Controllers\AdminController;
use TurnosCafe\Controllers\ApiController;
use TurnosCafe\Controllers\AuthController;
use TurnosCafe\Controllers\WorkerController;

$route = $_GET['r'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    csrf_check();
}

$routes = [
    'GET login'               => [AuthController::class, 'showLogin'],
    'POST login'              => [AuthController::class, 'login'],
    'GET logout'              => [AuthController::class, 'logout'],

    'GET admin/dashboard'     => [AdminController::class, 'dashboard'],
    'GET admin/calendar'      => [AdminController::class, 'calendar'],
    'POST admin/publish'      => [AdminController::class, 'publish'],
    'GET admin/workers'       => [AdminController::class, 'workers'],
    'POST admin/workers'      => [AdminController::class, 'saveWorker'],
    'POST admin/workers/toggle' => [AdminController::class, 'toggleWorker'],
    'GET admin/availability'  => [AdminController::class, 'availability'],
    'GET admin/requests'      => [AdminController::class, 'requests'],
    'POST admin/requests'     => [AdminController::class, 'resolveRequest'],
    'GET admin/attendance'    => [AdminController::class, 'attendance'],
    'GET admin/history'       => [AdminController::class, 'history'],

    'GET worker/shifts'       => [WorkerController::class, 'shifts'],
    'POST worker/attendance'  => [WorkerController::class, 'attendance'],
    'GET worker/availability' => [WorkerController::class, 'availability'],
    'POST worker/availability' => [WorkerController::class, 'saveAvailability'],
    'GET worker/request'      => [WorkerController::class, 'requestForm'],
    'POST worker/request'     => [WorkerController::class, 'createRequest'],
    'GET worker/requests'     => [WorkerController::class, 'requests'],

    'GET notifications'       => [WorkerController::class, 'notifications'],
    'POST notifications/read' => [WorkerController::class, 'markRead'],

    'POST api/shifts/validate' => [ApiController::class, 'validateShift'],
    'POST api/shifts/save'     => [ApiController::class, 'saveShift'],
    'POST api/shifts/delete'   => [ApiController::class, 'deleteShift'],
    'POST api/requests/validate' => [ApiController::class, 'validateRequest'],
];

if ($route === '') {
    $user = Auth::user();
    redirect($user ? ($user['role'] === 'admin' ? 'admin/dashboard' : 'worker/shifts') : 'login');
}

$handler = $routes["$method $route"] ?? null;
if (!$handler) {
    http_response_code(404);
    exit('Página no encontrada.');
}

try {
    [$class, $action] = $handler;
    (new $class())->$action();
} catch (Throwable $ex) {
    error_log((string)$ex);
    http_response_code(500);
    if (str_starts_with($route, 'api/')) {
        json(['ok' => false, 'errors' => ['Error interno del servidor.']], 500);
    }
    exit('Ocurrió un error inesperado. Intenta nuevamente.');
}
