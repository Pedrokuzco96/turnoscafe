<?php
declare(strict_types=1);

/**
 * Arranque de la aplicación: configuración, autoload, sesión y base de datos.
 */

$configFile = __DIR__ . '/../config/config.php';
if (!file_exists($configFile)) {
    http_response_code(500);
    exit('Falta config/config.php. Copia config/config.example.php y ajusta los datos de conexión.');
}
$GLOBALS['CONFIG'] = require $configFile;

date_default_timezone_set($GLOBALS['CONFIG']['timezone'] ?? 'America/Santiago');

spl_autoload_register(function (string $class): void {
    $prefix = 'TurnosCafe\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/helpers.php';

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('turnoscafe');
    session_start();
}

TurnosCafe\Database::connect($GLOBALS['CONFIG']['db']);
