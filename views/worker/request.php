<?php $scripts = ['request.js']; ?>
<a href="<?= url('worker/requests') ?>" class="back">‹ Mis solicitudes</a>
<?php if (!$shifts): ?>
    <p class="empty">No tienes turnos próximos disponibles para solicitar cambios.</p>
<?php else: ?>
<form method="post" action="<?= url('worker/request') ?>" id="request-form" class="stack">
    <?= csrf_field() ?>
    <label>Turno a modificar
        <select name="shift_id">
            <?php foreach ($shifts as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $selected ? 'selected' : '' ?>
                        data-date="<?= e($s['date']) ?>" data-start="<?= e($s['start_time']) ?>" data-end="<?= e($s['end_time']) ?>">
                    <?= e(fecha_corta($s['date'])) ?> · <?= e($s['start_time']) ?>–<?= e($s['end_time']) ?> · <?= e($s['position']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <p class="small strong">Tipo de solicitud</p>
    <label class="radio-card"><input type="radio" name="type" value="cambio" checked>
        <span><strong>Cambiar fecha u horario</strong><small>Propón un nuevo bloque para este turno.</small></span></label>
    <label class="radio-card"><input type="radio" name="type" value="liberar">
        <span><strong>Liberar turno</strong><small>No podrás asistir; el administrador buscará reemplazo.</small></span></label>

    <div id="change-fields">
        <label>Nueva fecha <input type="date" name="new_date" min="<?= e(today()) ?>"></label>
        <div class="row-2">
            <label>Desde <input type="time" name="new_start" step="900"></label>
            <label>Hasta <input type="time" name="new_end" step="900"></label>
        </div>
    </div>

    <label>Motivo <input name="reason" required minlength="5" maxlength="255" placeholder="Ej.: tengo examen en el instituto"></label>
    <div id="request-validation" class="validation"></div>
    <button class="btn btn-dark btn-block" id="send-request">Enviar solicitud</button>
</form>
<?php endif; ?>
