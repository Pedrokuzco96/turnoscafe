<?php
/** @var string $content @var string $title @var string $active */
use TurnosCafe\Auth;

$me = Auth::user();
$mobile = $mobile ?? false;
$unread = $me ? unread_count((int)$me['id']) : 0;
$adminNav = [
    'dashboard'    => ['admin/dashboard', 'Dashboard', '▦'],
    'calendar'     => ['admin/calendar', 'Calendario', '📅'],
    'workers'      => ['admin/workers', 'Trabajadores', '👥'],
    'requests'     => ['admin/requests', 'Solicitudes', '⇄'],
    'availability' => ['admin/availability', 'Disponibilidad', '◷'],
    'attendance'   => ['admin/attendance', 'Asistencia', '✓'],
    'history'      => ['admin/history', 'Historial', '☰'],
];
$workerNav = [
    'shifts'       => ['worker/shifts', 'Turnos', '📅'],
    'availability' => ['worker/availability', 'Disponibilidad', '◷'],
    'requests'     => ['worker/requests', 'Solicitudes', '⇄'],
    'notifications'=> ['notifications', 'Avisos', '🔔'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? '') ?> · <?= e(config('app_name')) ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="<?= $mobile ? 'is-mobile' : 'is-admin' ?>">

<?php if (!$mobile): ?>
<aside class="sidebar">
    <a class="brand" href="<?= url('admin/dashboard') ?>"><span class="brand-cup">☕</span> TurnosCafé</a>
    <p class="sidebar-label">Menú</p>
    <nav>
        <?php foreach ($adminNav as $key => [$route, $label, $icon]): ?>
            <a href="<?= url($route) ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>">
                <span class="nav-icon"><?= $icon ?></span><?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-user">
        <span class="avatar"><?= e(initials($me['name'])) ?></span>
        <div><strong><?= e($me['name']) ?></strong><small><?= e(config('business')) ?></small></div>
        <a href="<?= url('logout') ?>" class="logout" title="Cerrar sesión">Salir</a>
    </div>
</aside>
<main class="main">
    <header class="topbar">
        <div>
            <h1><?= e($title ?? '') ?></h1>
            <?php if (!empty($subtitle)): ?><p class="muted"><?= e($subtitle) ?></p><?php endif; ?>
        </div>
        <a href="<?= url('notifications') ?>" class="bell" title="Notificaciones">🔔<?php if ($unread): ?><span class="badge-dot"><?= $unread ?></span><?php endif; ?></a>
    </header>
    <?php foreach (take_flash() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<?php else: ?>
<div class="phone">
    <header class="phone-top">
        <h1><?= e($title ?? '') ?></h1>
        <div class="phone-actions">
            <a href="<?= url('notifications') ?>" class="bell">🔔<?php if ($unread): ?><span class="badge-dot"><?= $unread ?></span><?php endif; ?></a>
            <a href="<?= url('logout') ?>" class="logout" title="Cerrar sesión">Salir</a>
        </div>
    </header>
    <div class="phone-body">
        <?php foreach (take_flash() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
    <nav class="tabbar">
        <?php foreach ($workerNav as $key => [$route, $label, $icon]): ?>
            <a href="<?= url($route) ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>"><span><?= $icon ?></span><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</div>
<?php endif; ?>

<script src="assets/js/app.js"></script>
<?php foreach ($scripts ?? [] as $s): ?>
<script src="assets/js/<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
