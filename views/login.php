<?php $role = $role === 'worker' ? 'worker' : 'admin'; ?>
<div class="login">
    <section class="login-hero">
        <p class="brand"><span class="brand-cup">☕</span> TurnosCafé</p>
        <h1>Organiza los turnos de tu equipo part-time en minutos</h1>
        <p>Calendario visual, validación automática de choques y un canal formal para solicitudes de cambio.</p>
        <ul class="checks">
            <li>Calendario semanal con arrastrar y soltar</li>
            <li>Alertas inmediatas de choque de horario</li>
            <li>Solicitudes de cambio con aprobación</li>
        </ul>
        <p class="login-business"><?= e(config('business')) ?></p>
    </section>
    <section class="login-form">
        <form method="post" action="<?= url('login') ?>" class="card">
            <h2>Iniciar sesión</h2>
            <p class="muted">Ingresa con la cuenta entregada por tu cafetería.</p>
            <?php foreach (take_flash() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?= csrf_field() ?>
            <div class="segmented">
                <a href="<?= url('login', ['role' => 'admin']) ?>" class="<?= $role === 'admin' ? 'on' : '' ?>">Administrador</a>
                <a href="<?= url('login', ['role' => 'worker']) ?>" class="<?= $role === 'worker' ? 'on' : '' ?>">Trabajador</a>
            </div>
            <input type="hidden" name="role" value="<?= e($role) ?>">
            <label>Correo electrónico
                <input type="email" name="email" required autocomplete="username"
                       value="<?= e($_SESSION['old_email'] ?? ($role === 'admin' ? 'admin@cafeokus.cl' : 'diego@cafeokus.cl')) ?>">
            </label>
            <label>Contraseña
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn btn-dark btn-block" type="submit">Ingresar</button>
            <p class="hint">Demo: <code>Admin123!</code> (administrador) · <code>Turnos123!</code> (trabajadores)</p>
            <p class="hint">Tus datos personales se tratan conforme a la Ley 19.628.</p>
        </form>
    </section>
</div>
