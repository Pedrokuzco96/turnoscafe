<?php
declare(strict_types=1);

use TurnosCafe\Database;

/** Escapa texto para HTML (previene XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function config(string $key, mixed $default = null): mixed
{
    return $GLOBALS['CONFIG'][$key] ?? $default;
}

function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

/** Lunes y domingo de la semana que contiene $date. */
function week_range(string $date): array
{
    $d = new DateTimeImmutable($date);
    $monday = $d->modify('-' . ((int)$d->format('N') - 1) . ' days');
    return [$monday->format('Y-m-d'), $monday->modify('+6 days')->format('Y-m-d')];
}

/** Arreglo con las 7 fechas (Y-m-d) de la semana. */
function week_days(string $weekStart): array
{
    $d = new DateTimeImmutable($weekStart);
    return array_map(fn($i) => $d->modify("+$i days")->format('Y-m-d'), range(0, 6));
}

const DIAS = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
const DIAS_LARGOS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

function fecha_corta(string $date): string
{
    $d = new DateTimeImmutable($date);
    return DIAS[(int)$d->format('N') - 1] . ' ' . $d->format('j') . ' ' . MESES[(int)$d->format('n') - 1];
}

function fecha_larga(string $date): string
{
    $d = new DateTimeImmutable($date);
    return DIAS_LARGOS[(int)$d->format('N') - 1] . ' ' . $d->format('j') . ' de ' . MESES[(int)$d->format('n') - 1];
}

function horas(float $h): string
{
    return rtrim(rtrim(number_format($h, 1, ',', ''), '0'), ',') . ' h';
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), (string)$token)) {
        http_response_code(419);
        exit('La sesión expiró. Vuelve a cargar la página.');
    }
}

/* ---------- Mensajes flash ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Vistas y JSON ---------- */

function view(string $template, array $data = [], string $layout = 'layout'): void
{
    extract($data);
    ob_start();
    require __DIR__ . '/../views/' . $template . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/' . $layout . '.php';
}

function json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function input(string $key, mixed $default = null): mixed
{
    static $json = null;
    if ($json === null) {
        $json = [];
        if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $json = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
        }
    }
    $v = $json[$key] ?? $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function valid_date(?string $d): bool
{
    return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4));
}

function valid_time(?string $t): bool
{
    return is_string($t) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) === 1;
}

/* ---------- Notificaciones y trazabilidad ---------- */

function notify(int $userId, string $message, ?string $link = null): void
{
    Database::exec(
        'INSERT INTO notifications (user_id, message, link, created_at) VALUES (?, ?, ?, ?)',
        [$userId, $message, $link, now()]
    );
}

function log_history(?int $shiftId, string $action, string $detail, ?int $userId): void
{
    Database::exec(
        'INSERT INTO shift_history (shift_id, action, detail, user_id, created_at) VALUES (?, ?, ?, ?, ?)',
        [$shiftId, $action, $detail, $userId, now()]
    );
}

function unread_count(int $userId): int
{
    return (int)Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
}
