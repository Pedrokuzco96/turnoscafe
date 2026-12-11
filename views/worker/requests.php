<?php
$tabs = ['todas' => 'Todas', 'pendiente' => 'Pendientes', 'resueltas' => 'Resueltas'];
$tagClass = ['pendiente' => 'tag-warn', 'aprobada' => 'tag-ok', 'rechazada' => 'tag-error'];
?>
<?php if ($latest): ?>
    <div class="info-box ok">🔔 <?= e($latest['message']) ?></div>
<?php endif; ?>
<div class="segmented">
    <?php foreach ($tabs as $k => $label): ?>
        <a href="<?= url('worker/requests', ['tab' => $k]) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>
<?php if (!$requests): ?><p class="empty">Aún no tienes solicitudes.</p><?php endif; ?>
<?php foreach ($requests as $r): ?>
    <div class="req-card">
        <div class="req-top">
            <strong><?= $r['type'] === 'cambio' ? 'Cambio de horario' : 'Liberar turno' ?></strong>
            <span class="tag <?= $tagClass[$r['status']] ?>"><?= ucfirst(e($r['status'])) ?></span>
        </div>
        <p class="small"><?= e(fecha_corta($r['date'])) ?> <?= e($r['start_time']) ?>–<?= e($r['end_time']) ?>
            <?php if ($r['type'] === 'cambio'): ?> → <?= e(fecha_corta($r['new_date'])) ?> <?= e($r['new_start']) ?>–<?= e($r['new_end']) ?><?php endif; ?></p>
        <small class="muted">
            <?php if ($r['status'] === 'pendiente'): ?>Enviada <?= e(fecha_corta(substr($r['created_at'], 0, 10))) ?>, <?= e(substr($r['created_at'], 11, 5)) ?>
            <?php else: ?>Respondida por <?= e($r['admin_name'] ?? 'administración') ?><?= $r['admin_comment'] ? ': ' . e($r['admin_comment']) : '' ?><?php endif; ?>
        </small>
    </div>
<?php endforeach; ?>
<a href="<?= url('worker/request') ?>" class="btn btn-dark btn-block mt">+ Nueva solicitud</a>
