<?php
$max = max(1, ...array_column($coverage, 'required'));
[$from, $to] = week_range($week);
?>
<p class="muted page-sub">Semana del <?= e(fecha_corta($from)) ?> al <?= e(fecha_corta($to)) ?> · <?= e(config('business')) ?></p>

<section class="kpis">
    <div class="kpi">
        <span class="kpi-label">Turnos cubiertos</span>
        <strong><?= $covered ?> / <?= $total ?></strong>
        <span class="tag <?= $covered < $total ? 'tag-warn' : 'tag-ok' ?>"><?= $total ? round($covered * 100 / $total) : 0 ?>%</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Horas planificadas</span>
        <strong><?= e(horas($hours)) ?></strong>
        <span class="muted">en la semana</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Solicitudes pendientes</span>
        <strong><?= $pending ?></strong>
        <?php if ($pending): ?><a class="tag tag-warn" href="<?= url('admin/requests') ?>">Revisar</a><?php endif; ?>
    </div>
    <div class="kpi">
        <span class="kpi-label">Choques de horario</span>
        <strong><?= $conflicts ?></strong>
        <span class="tag <?= $conflicts ? 'tag-error' : 'tag-ok' ?>"><?= $conflicts ? 'Revisar' : 'OK' ?></span>
    </div>
</section>

<section class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Cobertura por día (turnos)</h2></div>
        <div class="bars">
            <?php foreach ($coverage as $c): ?>
                <div class="bar-col" title="<?= e($c['label']) ?>: <?= $c['assigned'] ?> de <?= $c['required'] ?>">
                    <div class="bar-pair">
                        <span class="bar bar-req" style="height: <?= round($c['required'] * 100 / $max) ?>%"></span>
                        <span class="bar <?= $c['assigned'] < $c['required'] ? 'bar-low' : 'bar-ok' ?>" style="height: <?= round($c['assigned'] * 100 / $max) ?>%"></span>
                    </div>
                    <span class="bar-label"><?= e($c['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="legend"><span class="sw sw-req"></span>Requeridos <span class="sw sw-ok"></span>Asignados <span class="sw sw-low"></span>Baja dotación</p>
    </div>

    <div class="card">
        <div class="card-head"><h2>Solicitudes recientes</h2><span class="tag tag-warn"><?= $pending ?> pendientes</span></div>
        <?php if (!$recentRequests): ?>
            <p class="empty">No hay solicitudes pendientes.</p>
        <?php endif; ?>
        <?php foreach ($recentRequests as $r): ?>
            <a class="list-row" href="<?= url('admin/requests') ?>">
                <span class="avatar"><?= e(initials($r['name'])) ?></span>
                <span><strong><?= e($r['name']) ?></strong><br>
                    <small class="muted"><?= $r['type'] === 'cambio' ? 'Cambio' : 'Liberar turno' ?> · <?= e(fecha_corta($r['date'])) ?> <?= e($r['start_time']) ?>–<?= e($r['end_time']) ?></small></span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
        <a class="btn btn-light btn-block" href="<?= url('admin/requests') ?>">Ver todas las solicitudes</a>
    </div>
</section>

<section class="card">
    <div class="card-head"><h2>Turnos de hoy — <?= e(fecha_larga(today())) ?></h2><a class="btn btn-light" href="<?= url('admin/calendar') ?>">Ir al calendario</a></div>
    <table class="table">
        <thead><tr><th>Trabajador</th><th>Horario</th><th>Puesto</th><th>Asistencia (registro web)</th></tr></thead>
        <tbody>
        <?php if (!$todayShifts): ?><tr><td colspan="4" class="empty">No hay turnos programados para hoy.</td></tr><?php endif; ?>
        <?php foreach ($todayShifts as $s): ?>
            <tr>
                <td><?= $s['name'] ? e($s['name']) : '<span class="tag tag-error">Falta personal</span>' ?></td>
                <td><?= e($s['start_time']) ?> – <?= e($s['end_time']) ?></td>
                <td><?= e($s['position']) ?></td>
                <td>
                    <?php if ($s['check_in']): ?>
                        <span class="tag tag-ok">Entrada <?= e(substr($s['check_in'], 11, 5)) ?><?= $s['check_out'] ? ' · Salida ' . e(substr($s['check_out'], 11, 5)) : '' ?></span>
                    <?php elseif ($s['start_time'] < date('H:i') && $s['name']): ?>
                        <span class="tag tag-error">Sin marcaje</span>
                    <?php else: ?>
                        <span class="tag">Programado</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
