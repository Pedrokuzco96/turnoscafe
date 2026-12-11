<?php
[$from, $to] = week_range($week);
$byDay = [];
foreach ($shifts as $s) {
    $byDay[$s['date']][] = $s;
}
$activeWorkers = array_values(array_filter($workers, fn($w) => (int)$w['active'] === 1));
$scripts = ['calendar.js'];
?>
<div class="toolbar">
    <div class="week-nav">
        <a class="btn btn-light" href="<?= url('admin/calendar', ['week' => $prev]) ?>">‹</a>
        <strong><?= e(fecha_corta($from)) ?> – <?= e(fecha_corta($to)) ?></strong>
        <a class="btn btn-light" href="<?= url('admin/calendar', ['week' => $next]) ?>">›</a>
        <a class="btn btn-light" href="<?= url('admin/calendar') ?>">Hoy</a>
    </div>
    <div class="toolbar-actions">
        <form method="post" action="<?= url('admin/publish') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="week" value="<?= e($week) ?>">
            <button class="btn btn-light" <?= $unpublished ? '' : 'disabled' ?>>Publicar horario<?= $unpublished ? " ($unpublished)" : '' ?></button>
        </form>
        <button class="btn btn-dark" data-new-shift>+ Nuevo turno</button>
    </div>
</div>

<?php if ($unpublished): ?>
    <div class="alert alert-info">Hay <?= $unpublished ?> turno(s) en borrador. Los trabajadores solo los verán después de pulsar <strong>Publicar horario</strong>.</div>
<?php endif; ?>

<div class="calendar-wrap">
    <aside class="team card">
        <h2>Equipo</h2>
        <p class="muted small">Arrastra un nombre a un día del calendario.</p>
        <?php foreach ($activeWorkers as $w):
            $h = $weekHours[$w['id']] ?? 0;
            $pct = min(100, round($h * 100 / max(1, $w['max_weekly_hours']))); ?>
            <div class="team-item" draggable="true" data-worker-id="<?= (int)$w['id'] ?>" data-position="<?= e($w['position']) ?>">
                <strong><?= e($w['name']) ?></strong>
                <small class="muted"><?= e($w['position']) ?> · <?= e(horas($h)) ?> / <?= (int)$w['max_weekly_hours'] ?> h</small>
                <span class="meter"><span style="width: <?= $pct ?>%" class="<?= $h > $w['max_weekly_hours'] ? 'over' : '' ?>"></span></span>
            </div>
        <?php endforeach; ?>
    </aside>

    <div class="calendar card">
        <div class="cal-grid">
            <?php foreach ($days as $i => $day): ?>
                <div class="cal-day <?= $day === today() ? 'is-today' : '' ?>" data-date="<?= e($day) ?>">
                    <div class="cal-day-head">
                        <span><?= DIAS[$i] ?></span><strong><?= (int)substr($day, 8, 2) ?></strong>
                    </div>
                    <div class="cal-day-body">
                        <?php foreach ($byDay[$day] ?? [] as $s): ?>
                            <button class="shift <?= $s['user_id'] ? '' : 'shift-empty' ?> <?= (int)$s['published'] ? '' : 'shift-draft' ?>"
                                    data-shift='<?= e(json_encode([
                                        'id' => (int)$s['id'], 'user_id' => $s['user_id'] ? (int)$s['user_id'] : null, 'date' => $s['date'],
                                        'start_time' => $s['start_time'], 'end_time' => $s['end_time'], 'position' => $s['position'],
                                    ])) ?>'>
                                <strong><?= $s['user_id'] ? e($s['name']) : '+ Falta 1 persona' ?></strong>
                                <small><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?> · <?= e($s['position']) ?></small>
                                <?php if (!(int)$s['published']): ?><em>Borrador</em><?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                        <div class="drop-hint">Soltar aquí</div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal: nuevo / editar turno con validación en tiempo real -->
<dialog id="shift-modal" class="modal">
    <form id="shift-form" method="dialog">
        <div class="modal-head">
            <div><h2 id="shift-modal-title">Nuevo turno</h2><p class="muted small">Se valida automáticamente antes de guardar.</p></div>
            <button type="button" class="icon-btn" data-close>✕</button>
        </div>
        <input type="hidden" name="id">
        <label>Trabajador
            <select name="user_id">
                <option value="">— Sin asignar (falta personal) —</option>
                <?php foreach ($activeWorkers as $w): ?>
                    <option value="<?= (int)$w['id'] ?>" data-position="<?= e($w['position']) ?>"><?= e($w['name']) ?> — <?= e($w['position']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="row-2">
            <label>Fecha <input type="date" name="date" required min="<?= e($days[0]) ?>"></label>
            <label>Rol en el turno
                <select name="position"><?php foreach ($positions as $p): ?><option><?= e($p) ?></option><?php endforeach; ?></select>
            </label>
        </div>
        <div class="row-2">
            <label>Hora inicio <input type="time" name="start_time" required step="900"></label>
            <label>Hora término <input type="time" name="end_time" required step="900"></label>
        </div>
        <p class="small strong">Validación automática</p>
        <div id="validation" class="validation"><p class="muted small">Completa los datos para validar.</p></div>
        <div class="modal-foot">
            <button type="button" class="btn btn-danger-light" id="delete-shift" hidden>Eliminar</button>
            <span class="spacer"></span>
            <button type="button" class="btn btn-light" data-close>Cancelar</button>
            <button type="submit" class="btn btn-dark" id="save-shift" disabled>Guardar turno</button>
        </div>
    </form>
</dialog>
