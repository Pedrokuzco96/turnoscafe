<?php
declare(strict_types=1);

namespace TurnosCafe;

use PDO;

/**
 * Conexión única a la base de datos mediante PDO.
 * Soporta MySQL (producción) y SQLite (demo local / pruebas).
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'mysql';

    public static function connect(array $db): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        self::$driver = $db['driver'] ?? 'mysql';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (self::$driver === 'sqlite') {
            self::$pdo = new PDO('sqlite:' . $db['sqlite_path'], null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $db['host'], (int)($db['port'] ?? 3306), $db['database']
            );
            self::$pdo = new PDO($dsn, $db['username'], $db['password'], $options);
        }
        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new \RuntimeException('La base de datos no está conectada.');
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    /** Ejecuta una consulta preparada y devuelve todas las filas. */
    public static function all(string $sql, array $params = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return array_map([self::class, 'normalizeRow'], $st->fetchAll());
    }

    /** Devuelve la primera fila o null. */
    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : self::normalizeRow($row);
    }

    /** Devuelve el valor de la primera columna de la primera fila. */
    public static function value(string $sql, array $params = []): mixed
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }

    /** INSERT/UPDATE/DELETE. Devuelve filas afectadas. */
    public static function exec(string $sql, array $params = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public static function lastId(): int
    {
        return (int)self::pdo()->lastInsertId();
    }

    /**
     * MySQL devuelve TIME como "HH:MM:SS"; la aplicación trabaja con "HH:MM".
     */
    private static function normalizeRow(array $row): array
    {
        foreach (['start_time', 'end_time', 'new_start', 'new_end'] as $col) {
            if (isset($row[$col]) && is_string($row[$col]) && strlen($row[$col]) === 8) {
                $row[$col] = substr($row[$col], 0, 5);
            }
        }
        return $row;
    }
}
