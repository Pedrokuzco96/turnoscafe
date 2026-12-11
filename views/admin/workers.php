<?php $positions = ['Barista', 'Cajero', 'Mesero', 'Cocina']; ?>
<section class="grid-main-side">
    <div class="card">
        <div class="card-head"><h2>Equipo de <?= e(config('business')) ?></h2><span class="muted small">Semana actual</span></div>
        <table class="table">
            <thead><tr><th>Nombre</th><th>Rol</th><th>Horas semana</th><th>Disponibilidad</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($workers as $w):
                $h = $hours[$w['id']] ?? 0; ?>
                <tr class="<?= $w['active'] ? '' : 'row-off' ?>">
                    <td><span class="avatar sm"><?= e(initials($w['name'])) ?></span> <strong><?= e($w['name']) ?></strong><br><small class="muted"><?= e($w['email']) ?></small></td>
                    <td><?= e($w['position']) ?></td>
                    <td><?= e(horas($h)) ?> / <?= (int)$w['max_weekly_hours'] ?> h
                        <span class="meter"><span class="<?= $h > $w['max_weekly_hours'] ? 'over' : '' ?>" style="width: <?= min(100, round($h * 100 / max(1, $w['max_weekly_hours']))) ?>%"></span></span></td>
                    <td><?= $w['slots'] ? '<span class="tag tag-ok">Registrada</span>' : '<span class="tag tag-warn">No registra</span>' ?></td>
                    <td><?= $w['active'] ? 'Activo' : 'Inactivo' ?></td>
                    <td class="actions">
                        <a class="btn btn-light btn-sm" href="<?= url('admin/workers', ['edit' => $w['id']]) ?>">Editar</a>
                        <form method="post" action="<?= url('admin/workers/toggle') ?>">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                            <button class="btn btn-sm <?= $w['active'] ? 'btn-danger-light' : 'btn-light' ?>" data-confirm="<?= $w['active'] ? '¿Desactivar a ' . e($w['name']) . '? No podrá recibir turnos.' : '' ?>"><?= $w['active'] ? 'Desactivar' : 'Reactivar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form class="card form" method="post" action="<?= url('admin/workers') ?>">
        <div class="card-head"><h2><?= $edit ? 'Editar trabajador' : '+ Agregar trabajador' ?></h2>
            <?php if ($edit): ?><a href="<?= url('admin/workers') ?>" class="icon-btn">✕</a><?php endif; ?></div>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <label>Nombre completo <input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
        <label>Correo <input type="email" name="email" required value="<?= e($edit['email'] ?? '') ?>"></label>
        <label>Teléfono <input name="phone" value="<?= e($edit['phone'] ?? '') ?>" placeholder="+56 9 ..."></label>
        <div class="row-2">
            <label>Rol
                <select name="position"><?php foreach ($positions as $p): ?>
                    <option <?= ($edit['position'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Jornada máx. semanal (h) <input type="number" name="max_weekly_hours" min="1" max="30" value="<?= (int)($edit['max_weekly_hours'] ?? 20) ?>"></label>
        </div>
        <label><?= $edit ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' ?>
            <input type="password" name="password" minlength="8" <?= $edit ? '' : 'required' ?> autocomplete="new-password"></label>
        <button class="btn btn-dark btn-block"><?= $edit ? 'Guardar cambios' : 'Agregar al equipo' ?></button>
        <p class="hint">La jornada part-time se usa para advertir cuando un turno supera el máximo semanal.</p>
    </form>
</section>
