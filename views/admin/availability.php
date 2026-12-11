<?php use TurnosCafe\ShiftValidator; [$from, $to] = week_range($week); ?>
<div class="toolbar">
    <div class="week-nav">
        <a class="btn btn-light" href="<?= url('admin/availability', ['week' => $prev]) ?>">‹</a>
        <strong><?= e(fecha_corta($from)) ?> – <?= e(fecha_corta($to)) ?></strong>
        <a class="btn btn-light" href="<?= url('admin/availability', ['week' => $next]) ?>">›</a>
    </div>
    <p class="legend"><span class="sw sw-ok"></span>Disponible · M = Mañana 08–12 · T = Tarde 12–16 · N = Noche 16–20</p>
</div>
<div class="card scroll-x">
    <table class="table avail-table">
        <thead>
        <tr><th>Trabajador</th>
            <?php foreach ($days as $i => $d): ?><th><?= DIAS[$i] ?> <?= (int)substr($d, 8, 2) ?></th><?php endforeach; ?>
            <th>Comentario</th></tr>
        </thead>
        <tbody>
        <?php foreach ($workers as $w): ?>
            <tr>
                <td><strong><?= e($w['name']) ?></strong><br><small class="muted"><?= e($w['position']) ?></small></td>
                <?php foreach ($days as $d): ?>
                    <td class="slots">
                        <?php foreach (ShiftValidator::SLOTS as $slot => $_): ?>
                            <span class="slot <?= !empty($grid[$w['id']][$d][$slot]) ? 'on' : '' ?>"><?= mb_substr(ShiftValidator::SLOT_LABELS[$slot], 0, 1) ?></span>
                        <?php endforeach; ?>
                    </td>
                <?php endforeach; ?>
                <td class="small"><?= isset($notes[$w['id']]) ? e($notes[$w['id']]['comment'] ?? '—') : '<span class="tag tag-warn">Sin registrar</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
