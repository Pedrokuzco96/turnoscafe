<?php
declare(strict_types=1);

namespace TurnosCafe\Controllers;

use TurnosCafe\Auth;

final class AuthController
{
    public function showLogin(): void
    {
        if ($user = Auth::user()) {
            redirect($user['role'] === 'admin' ? 'admin/dashboard' : 'worker/shifts');
        }
        view('login', ['role' => $_GET['role'] ?? 'admin'], 'layout_guest');
    }

    public function login(): void
    {
        $role = input('role') === 'worker' ? 'worker' : 'admin';
        $email = (string)input('email', '');

        // Limitación simple de intentos fallidos por sesión.
        $_SESSION['login_fails'] = $_SESSION['login_fails'] ?? 0;
        if ($_SESSION['login_fails'] >= 5 && time() - ($_SESSION['login_last'] ?? 0) < 60) {
            flash('error', 'Demasiados intentos. Espera un minuto antes de volver a intentar.');
            redirect('login', ['role' => $role]);
        }

        if (!Auth::attempt($email, (string)input('password', ''), $role)) {
            $_SESSION['login_fails']++;
            $_SESSION['login_last'] = time();
            flash('error', 'Correo, contraseña o perfil incorrectos.');
            $_SESSION['old_email'] = $email;
            redirect('login', ['role' => $role]);
        }

        unset($_SESSION['login_fails'], $_SESSION['old_email']);
        redirect($role === 'admin' ? 'admin/dashboard' : 'worker/shifts');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('login');
    }
}
