<?php
use TurnosCafe\ShiftValidator;
[$from, $to] = week_range($week);
$count = array_sum(array_map('count', $selected));
?>
<div class="week-head">
    <a href="<?= url('worker/availability', ['week' => $prev]) ?>">‹</a>
    <strong>Semana <?= (int)substr($from, 8, 2) ?> – <?= e(fecha_corta($to)) ?></strong>
    <a href="<?= url('worker/availability', ['week' => $nextWeek]) ?>">›</a>
</div>

<?php if ($open): ?>
    <div class="info-box">ⓘ Marca los bloques en que puedes trabajar. Plazo: <?= e(fecha_larga($deadline)) ?>, 23:59.</div>
<?php else: ?>
    <div class="info-box warn">🔒 El plazo de esta semana cerró. Para cambios, envía una solicitud de cambio de turno.</div>
<?php endif; ?>

<form method="post" action="<?= url('worker/availability') ?>" class="avail-form">
    <?= csrf_field() ?>
    <input type="hidden" name="week" value="<?= e($week) ?>">
    <table class="avail-grid">
        <thead><tr><th></th>
            <?php foreach (ShiftValidator::SLOTS as $slot => [$a, $b]): ?>
                <th><?= ShiftValidator::SLOT_LABELS[$slot] ?><br><small><?= substr($a, 0, 2) ?>–<?= substr($b, 0, 2) ?></small></th>
            <?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($days as $i => $d): ?>
            <tr>
                <th><?= DIAS[$i] ?><br><small><?= (int)substr($d, 8, 2) ?> <?= MESES[(int)substr($d, 5, 2) - 1] ?></small></th>
                <?php foreach (ShiftValidator::SLOTS as $slot => $_): ?>
                    <td><label class="cell">
                        <input type="checkbox" name="slots[<?= e($d) ?>][]" value="<?= e($slot) ?>" <?= !empty($selected[$d][$slot]) ? 'checked' : '' ?> <?= $open ? '' : 'disabled' ?>>
                        <span>✓</span></label></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="small muted" id="avail-count"><?= $count ?> bloques seleccionados · hasta <?= $count * 4 ?> h disponibles</p>
    <label class="small">Comentario (opcional)
        <input name="comment" maxlength="255" value="<?= e($note['comment'] ?? '') ?>" placeholder="Ej.: martes en la mañana tengo clases" <?= $open ? '' : 'disabled' ?>>
    </label>
    <button class="btn btn-dark btn-block" <?= $open ? '' : 'disabled' ?>>Guardar disponibilidad</button>
</form>
