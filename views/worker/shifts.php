<?php
[$from, $to] = week_range($week);
$first = explode(' ', $user['name'])[0];
$statusTag = function (array $s): string {
    if ($s['request_status'] === 'pendiente') return '<span class="tag tag-warn">Cambio solicitado</span>';
    if ($s['check_in']) return '<span class="tag tag-ok">Asistido</span>';
    if ("{$s['date']} {$s['end_time']}" < date('Y-m-d H:i')) return '<span class="tag tag-error">Sin marcaje</span>';
    return '<span class="tag">Programado</span>';
};
?>
<h2 class="hello">Hola, <?= e($first) ?></h2>
<p class="muted small">Esta semana: <?= count($shifts) ?> turnos · <?= e(horas($weekHours)) ?> de <?= (int)$user['max_weekly_hours'] ?> h</p>

<?php if ($next): ?>
<div class="next-shift">
    <small>PRÓXIMO TURNO</small>
    <strong><?= $next['date'] === today() ? 'Hoy, ' : '' ?><?= e(fecha_larga($next['date'])) ?></strong>
    <span><?= e($next['start_time']) ?> – <?= e($next['end_time']) ?> · <?= e($next['position']) ?></span>
    <?php if ($canCheckIn || $canCheckOut): ?>
        <form method="post" action="<?= url('worker/attendance') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="shift_id" value="<?= (int)$next['id'] ?>">
            <button name="action" value="<?= $canCheckIn ? 'in' : 'out' ?>" class="btn btn-white btn-block"><?= $canCheckIn ? 'Marcar entrada' : 'Marcar salida' ?></button>
        </form>
    <?php elseif ($next['check_in'] && $next['check_out']): ?>
        <p class="small">Asistencia registrada ✓</p>
    <?php else: ?>
        <button class="btn btn-white btn-block" disabled>Marcar entrada</button>
        <p class="small">Se habilita <?= (int)config('checkin_window_minutes', 15) ?> min antes del inicio.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="week-strip">
    <a href="<?= url('worker/shifts', ['week' => $prev]) ?>" class="nav">‹</a>
    <?php foreach (week_days($week) as $i => $d):
        $has = (bool)array_filter($shifts, fn($s) => $s['date'] === $d); ?>
        <span class="day <?= $d === today() ? 'today' : '' ?>"><small><?= mb_substr(DIAS[$i], 0, 1) ?></small><?= (int)substr($d, 8, 2) ?><?= $has ? '<i></i>' : '' ?></span>
    <?php endforeach; ?>
    <a href="<?= url('worker/shifts', ['week' => $nextWeek]) ?>" class="nav">›</a>
</div>

<div class="section-head"><h3>Turnos de la semana</h3><span class="muted small"><?= e(fecha_corta($from)) ?> – <?= e(fecha_corta($to)) ?></span></div>
<?php if (!$shifts): ?><p class="empty">No tienes turnos publicados esta semana.</p><?php endif; ?>
<?php foreach ($shifts as $s): ?>
    <div class="shift-row">
        <span class="date-box"><small><?= e(mb_strtoupper(DIAS[(int)(new DateTime($s['date']))->format('N') - 1])) ?></small><?= (int)substr($s['date'], 8, 2) ?></span>
        <span class="grow"><strong><?= e($s['start_time']) ?> – <?= e($s['end_time']) ?></strong><br>
            <small class="muted"><?= e($s['position']) ?> · <?= e(horas(\TurnosCafe\ShiftValidator::hoursBetween($s['start_time'], $s['end_time']))) ?></small></span>
        <?= $statusTag($s) ?>
    </div>
<?php endforeach; ?>
<a class="btn btn-light btn-block mt" href="<?= url('worker/request') ?>">Solicitar cambio de turno</a>
