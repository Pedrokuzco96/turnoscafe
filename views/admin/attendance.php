<?php [$from, $to] = week_range($week); ?>
<div class="toolbar">
    <div class="week-nav">
        <a class="btn btn-light" href="<?= url('admin/attendance', ['week' => $prev]) ?>">‹</a>
        <strong><?= e(fecha_corta($from)) ?> – <?= e(fecha_corta($to)) ?></strong>
        <a class="btn btn-light" href="<?= url('admin/attendance', ['week' => $next]) ?>">›</a>
    </div>
    <p class="muted small">Marcaje digital desde la web (sin hardware biométrico).</p>
</div>
<div class="card">
    <table class="table">
        <thead><tr><th>Fecha</th><th>Trabajador</th><th>Turno</th><th>Entrada</th><th>Salida</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r):
            $late = $r['check_in'] && substr($r['check_in'], 11, 5) > $r['start_time'];
            $past = "{$r['date']} {$r['end_time']}" < date('Y-m-d H:i'); ?>
            <tr>
                <td><?= e(fecha_corta($r['date'])) ?></td>
                <td><?= e($r['name']) ?></td>
                <td><?= e($r['start_time']) ?>–<?= e($r['end_time']) ?></td>
                <td><?= $r['check_in'] ? e(substr($r['check_in'], 11, 5)) : '—' ?></td>
                <td><?= $r['check_out'] ? e(substr($r['check_out'], 11, 5)) : '—' ?></td>
                <td>
                    <?php if ($r['check_in']): ?>
                        <span class="tag <?= $late ? 'tag-warn' : 'tag-ok' ?>"><?= $late ? 'Atraso' : 'A tiempo' ?></span>
                    <?php elseif ($past): ?>
                        <span class="tag tag-error">Ausente</span>
                    <?php else: ?>
                        <span class="tag">Programado</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
