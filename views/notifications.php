<form method="post" action="<?= url('notifications/read') ?>" class="right">
    <?= csrf_field() ?>
    <button class="btn btn-light btn-sm">Marcar todas como leídas</button>
</form>
<div class="card list">
    <?php if (!$items): ?><p class="empty">No tienes notificaciones.</p><?php endif; ?>
    <?php foreach ($items as $n): ?>
        <a class="list-row <?= $n['read_at'] ? '' : 'unread' ?>" href="<?= $n['link'] ? url($n['link']) : '#' ?>">
            <span class="dot"></span>
            <span><?= e($n['message']) ?><br><small class="muted"><?= e(substr($n['created_at'], 0, 16)) ?></small></span>
        </a>
    <?php endforeach; ?>
</div>
