<?php
/**
 * Configuración de TurnosCafé.
 * Copia este archivo como config/config.php y ajusta los valores.
 * config/config.php NO se sube al repositorio (ver .gitignore).
 */
return [
    'app_name' => 'TurnosCafé',
    'business' => 'Café OKUS',
    'timezone' => 'America/Santiago',

    // 'mysql' para producción; 'sqlite' para una demo local sin servidor de BD.
    'db' => [
        'driver'   => 'mysql',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'turnoscafe',
        'username' => 'turnoscafe',
        'password' => 'cambiar_esta_clave',
        'sqlite_path' => __DIR__ . '/../database/turnoscafe.sqlite',
    ],

    // Reglas de negocio
    'checkin_window_minutes' => 15,   // "Marcar entrada" se habilita 15 min antes
    'availability_deadline_day' => 5, // viernes (1=lunes ... 7=domingo) cierre de disponibilidad de la semana siguiente
];
