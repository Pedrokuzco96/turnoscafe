<?php
$tabs = ['pendiente' => 'Pendientes', 'aprobada' => 'Aprobadas', 'rechazada' => 'Rechazadas'];
?>
<div class="tabs">
    <?php foreach ($tabs as $k => $label): ?>
        <a href="<?= url('admin/requests', ['tab' => $k]) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= $label ?> (<?= $counts[$k] ?? 0 ?>)</a>
    <?php endforeach; ?>
</div>

<?php if (!$requests): ?>
    <div class="card"><p class="empty">No hay solicitudes en esta categoría.</p></div>
<?php endif; ?>

<?php foreach ($requests as $r): ?>
<article class="card request">
    <div class="request-head">
        <span class="avatar"><?= e(initials($r['name'])) ?></span>
        <div><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e($r['worker_position']) ?> · enviada <?= e(fecha_corta(substr($r['created_at'], 0, 10))) ?></small></div>
        <span class="tag <?= ['pendiente' => 'tag-warn', 'aprobada' => 'tag-ok', 'rechazada' => 'tag-error'][$r['status']] ?>"><?= ucfirst(e($r['status'])) ?></span>
    </div>

    <div class="compare">
        <div><small class="muted">Turno actual</small>
            <p><strong><?= e(fecha_corta($r['date'])) ?></strong> <?= e($r['start_time']) ?>–<?= e($r['end_time']) ?> · <?= e($r['position']) ?></p></div>
        <span class="arrow">→</span>
        <div><small class="muted"><?= $r['type'] === 'cambio' ? 'Propuesta' : 'Solicitud' ?></small>
            <?php if ($r['type'] === 'cambio'): ?>
                <p><strong><?= e(fecha_corta($r['new_date'])) ?></strong> <?= e($r['new_start']) ?>–<?= e($r['new_end']) ?></p>
            <?php else: ?>
                <p><strong>Liberar turno</strong> (queda sin asignar para buscar reemplazo)</p>
            <?php endif; ?></div>
    </div>
    <p class="quote">“<?= e($r['reason']) ?>”</p>

    <?php if (!empty($r['check'])): ?>
        <div class="validation">
            <?php foreach ($r['check']['errors'] as $m): ?><p class="v v-error"><?= e($m) ?></p><?php endforeach; ?>
            <?php foreach ($r['check']['warnings'] as $m): ?><p class="v v-warn"><?= e($m) ?></p><?php endforeach; ?>
            <?php foreach ($r['check']['success'] as $m): ?><p class="v v-ok"><?= e($m) ?></p><?php endforeach; ?>
            <?php if ($r['check']['ok']): ?><p class="v v-ok">Sin choques con otros turnos.</p><?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($r['status'] === 'pendiente'): ?>
        <form method="post" action="<?= url('admin/requests') ?>" class="resolve">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input name="comment" placeholder="Comentario para el trabajador (opcional)" maxlength="255">
            <button name="decision" value="rechazar" class="btn btn-danger-light">Rechazar</button>
            <button name="decision" value="aprobar" class="btn btn-dark" <?= isset($r['check']) && !$r['check']['ok'] ? 'disabled title="La propuesta genera un choque de horario"' : '' ?>>Aprobar cambio</button>
        </form>
    <?php elseif ($r['admin_comment']): ?>
        <p class="small muted">Comentario del administrador: <?= e($r['admin_comment']) ?></p>
    <?php endif; ?>
</article>
<?php endforeach; ?>
