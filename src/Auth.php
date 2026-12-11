<?php
declare(strict_types=1);

namespace TurnosCafe;

/**
 * Autenticación por sesión y control de acceso por rol (administrador / trabajador).
 */
final class Auth
{
    public static function attempt(string $email, string $password, string $role): bool
    {
        $user = Database::one('SELECT * FROM users WHERE email = ? AND active = 1', [mb_strtolower(trim($email))]);
        if (!$user || $user['role'] !== $role || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['role'] = $user['role'];
        return true;
    }

    public static function user(): ?array
    {
        static $cache = null;
        if ($cache === null && !empty($_SESSION['user_id'])) {
            $cache = Database::one(
                'SELECT id, name, email, role, position, max_weekly_hours FROM users WHERE id = ? AND active = 1',
                [$_SESSION['user_id']]
            );
        }
        return $cache;
    }

    public static function id(): int
    {
        return (int)(self::user()['id'] ?? 0);
    }

    public static function require(string $role): array
    {
        $user = self::user();
        if (!$user) {
            redirect('login');
        }
        if ($user['role'] !== $role) {
            http_response_code(403);
            exit('Acceso no autorizado para este perfil.');
        }
        return $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
