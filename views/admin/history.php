<div class="card">
    <p class="muted small">Trazabilidad de los últimos 100 movimientos sobre turnos y solicitudes.</p>
    <table class="table">
        <thead><tr><th>Fecha y hora</th><th>Acción</th><th>Detalle</th><th>Turno</th><th>Usuario</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $h): ?>
            <tr>
                <td><?= e(substr($h['created_at'], 0, 16)) ?></td>
                <td><span class="tag"><?= e($h['action']) ?></span></td>
                <td><?= e($h['detail']) ?></td>
                <td><?= $h['shift_id'] ? '#' . (int)$h['shift_id'] : '—' ?></td>
                <td><?= e($h['name'] ?? '—') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
