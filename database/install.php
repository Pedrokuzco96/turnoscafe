<?php
declare(strict_types=1);

/**
 * Instalador de TurnosCafé.
 *
 *   php database/install.php           Crea las tablas y carga datos de ejemplo (Café OKUS)
 *   php database/install.php --fresh   Borra todo y vuelve a crear
 *   php database/install.php --no-seed Solo crea las tablas
 */

if (PHP_SAPI !== 'cli') {
    exit('Ejecutar desde la terminal: php database/install.php');
}

require __DIR__ . '/../src/bootstrap.php';

use TurnosCafe\Database;

$args = array_slice($argv, 1);
$fresh = in_array('--fresh', $args, true);
$seed = !in_array('--no-seed', $args, true);
$driver = Database::driver();
$pdo = Database::pdo();

$tables = ['shift_history', 'notifications', 'change_requests', 'attendance', 'shifts', 'availability_notes', 'availability', 'users'];

if ($fresh) {
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    }
    foreach ($tables as $t) {
        $pdo->exec("DROP TABLE IF EXISTS $t");
    }
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
    echo "• Tablas eliminadas\n";
}

$sql = file_get_contents(__DIR__ . "/schema.$driver.sql");
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    $pdo->exec($statement);
}
echo "• Esquema creado ($driver)\n";

if (!$seed) {
    exit("Listo.\n");
}

if ((int)Database::value('SELECT COUNT(*) FROM users') > 0) {
    exit("• Ya existen datos; usa --fresh para reiniciar.\n");
}

/* ------------------------------------------------------------------
 * Datos de ejemplo: Café OKUS (caso piloto)
 * ------------------------------------------------------------------ */

$pdo->beginTransaction();

Database::exec(
    'INSERT INTO users (name, email, password_hash, role, position, phone, max_weekly_hours, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)',
    ['Carla Muñoz', 'admin@cafeokus.cl', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin', 'Administradora', '+56 9 1111 2222', 45, now()]
);
$adminId = Database::lastId();

// nombre, correo, puesto, horas máx., disponibilidad por día (0 = lunes)
$team = [
    'valentina' => ['Valentina Soto', 'valentina@cafeokus.cl', 'Barista', 20,
        [['manana', 'tarde'], ['manana', 'tarde'], ['manana', 'tarde'], ['manana', 'tarde'], ['manana', 'tarde'], ['manana'], []]],
    'diego' => ['Diego Rojas', 'diego@cafeokus.cl', 'Cajero', 20,
        [['tarde', 'noche'], ['noche'], ['tarde', 'noche'], ['manana', 'tarde'], ['tarde', 'noche'], ['manana', 'tarde', 'noche'], []]],
    'camila' => ['Camila Fuentes', 'camila@cafeokus.cl', 'Barista', 20,
        [['manana', 'tarde'], [], ['manana', 'tarde'], [], ['manana', 'tarde'], ['tarde', 'noche'], ['manana', 'tarde']]],
    'matias' => ['Matías Pérez', 'matias@cafeokus.cl', 'Mesero', 20,
        [[], ['tarde', 'noche'], [], ['tarde', 'noche'], [], ['manana', 'tarde', 'noche'], ['manana', 'tarde', 'noche']]],
    'javiera' => ['Javiera Lagos', 'javiera@cafeokus.cl', 'Cajero', 15,
        [['noche'], ['noche'], ['noche'], ['noche'], ['noche'], [], ['tarde', 'noche']]],
    'tomas' => ['Tomás Silva', 'tomas@cafeokus.cl', 'Mesero', 20,
        [['manana'], ['manana'], ['manana'], ['tarde', 'noche'], ['tarde', 'noche'], [], ['manana']]],
];

$ids = [];
foreach ($team as $key => [$name, $email, $position, $max]) {
    Database::exec(
        'INSERT INTO users (name, email, password_hash, role, position, phone, max_weekly_hours, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)',
        [$name, $email, password_hash('Turnos123!', PASSWORD_DEFAULT), 'worker', $position, '+56 9 ' . random_int(1000, 9999) . ' ' . random_int(1000, 9999), $max, now()]
    );
    $ids[$key] = Database::lastId();
}

// Semana actual (publicada) y semana siguiente (borrador).
[$thisWeek] = week_range(today());
$nextWeek = (new DateTimeImmutable($thisWeek))->modify('+7 days')->format('Y-m-d');

foreach ([$thisWeek, $nextWeek] as $week) {
    $days = week_days($week);
    foreach ($team as $key => $member) {
        foreach ($member[4] as $i => $slots) {
            foreach ($slots as $slot) {
                Database::exec('INSERT INTO availability (user_id, date, slot) VALUES (?, ?, ?)', [$ids[$key], $days[$i], $slot]);
            }
        }
        Database::exec('INSERT INTO availability_notes (user_id, week_start, comment, submitted_at) VALUES (?, ?, ?, ?)',
            [$ids[$key], $week, $key === 'valentina' ? 'Martes en la mañana tengo clases a partir de marzo.' : null, now()]);
    }
}

// día (0 = lunes), trabajador (null = falta personal), inicio, término, puesto
$plan = [
    [0, 'valentina', '08:00', '12:00', 'Barista'], [0, 'camila', '12:00', '16:00', 'Barista'],
    [0, 'diego', '14:00', '18:00', 'Cajero'],      [0, 'javiera', '16:00', '20:00', 'Cajero'],
    [1, 'valentina', '08:00', '12:00', 'Barista'], [1, 'tomas', '08:00', '12:00', 'Mesero'],
    [1, 'matias', '12:00', '16:00', 'Mesero'],     [1, 'javiera', '16:00', '20:00', 'Cajero'],
    [2, 'camila', '08:00', '12:00', 'Barista'],    [2, 'valentina', '12:00', '16:00', 'Barista'],
    [2, 'diego', '14:00', '18:00', 'Cajero'],      [2, 'javiera', '16:00', '20:00', 'Cajero'],
    [3, 'valentina', '12:00', '16:00', 'Cajero'],  [3, 'matias', '16:00', '20:00', 'Mesero'],
    [3, 'tomas', '16:00', '20:00', 'Barista'],
    [4, 'camila', '08:00', '12:00', 'Barista'],    [4, 'tomas', '12:00', '16:00', 'Mesero'],
    [4, 'diego', '16:00', '20:00', 'Cajero'],
    [5, 'matias', '08:00', '14:00', 'Mesero'],     [5, 'camila', '12:00', '16:00', 'Barista'],
    [5, 'diego', '14:00', '20:00', 'Cajero'],      [5, null, '16:00', '20:00', 'Barista'],
    [6, 'camila', '08:00', '12:00', 'Barista'],    [6, 'tomas', '08:00', '12:00', 'Mesero'],
    [6, 'matias', '14:00', '20:00', 'Mesero'],
];

$shiftIds = [];
foreach ([$thisWeek => 1, $nextWeek => 0] as $week => $published) {
    $days = week_days($week);
    foreach ($plan as $n => [$i, $key, $start, $end, $position]) {
        Database::exec(
            'INSERT INTO shifts (user_id, date, start_time, end_time, position, published, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$key ? $ids[$key] : null, $days[$i], $start, $end, $position, $published, $adminId, now()]
        );
        $sid = Database::lastId();
        $shiftIds[$week][$n] = $sid;
        log_history($sid, 'crear', "{$days[$i]} $start-$end", $adminId);

        // Asistencia registrada para turnos ya terminados de la semana publicada.
        if ($published && $key && "{$days[$i]} $end" < date('Y-m-d H:i')) {
            $in = (new DateTimeImmutable("{$days[$i]} $start"))->modify('-' . random_int(2, 9) . ' minutes')->format('Y-m-d H:i:s');
            Database::exec('INSERT INTO attendance (shift_id, check_in, check_out) VALUES (?, ?, ?)', [$sid, $in, "{$days[$i]} $end:00"]);
        }
    }
}
log_history(null, 'publicar', "Semana $thisWeek", $adminId);

// Solicitudes de cambio: una pendiente y una ya resuelta.
$days = week_days($nextWeek);
Database::exec(
    'INSERT INTO change_requests (shift_id, user_id, type, new_date, new_start, new_end, reason, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [$shiftIds[$nextWeek][10], $ids['diego'], 'cambio', $days[3], '12:00', '16:00', 'Tengo examen en el instituto el miércoles en la tarde.', 'pendiente', now()]
);
Database::exec(
    'INSERT INTO change_requests (shift_id, user_id, type, reason, status, admin_comment, created_at, resolved_at, resolved_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [$shiftIds[$thisWeek][23], $ids['tomas'], 'liberar', 'Viaje familiar fuera de la ciudad.', 'rechazada', 'No hay reemplazo disponible ese día.', now(), now(), $adminId]
);

notify($adminId, 'Diego Rojas solicitó un cambio de turno.', 'admin/requests');
foreach ($ids as $id) {
    notify($id, 'Se publicó tu horario de la semana del ' . fecha_corta($thisWeek) . '.', 'worker/shifts');
}
notify($ids['tomas'], 'Tu solicitud para liberar turno fue rechazada.', 'worker/requests');

$pdo->commit();

echo "• Datos de ejemplo de Café OKUS cargados\n";
echo "  Administrador: admin@cafeokus.cl / Admin123!\n";
echo "  Trabajador:    diego@cafeokus.cl / Turnos123!  (y el resto del equipo, misma clave)\n";
echo "Listo.\n";
