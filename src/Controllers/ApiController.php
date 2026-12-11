<?php
declare(strict_types=1);

namespace TurnosCafe\Controllers;

use TurnosCafe\Auth;
use TurnosCafe\Database as DB;
use TurnosCafe\ShiftService;

/**
 * Endpoints JSON usados por el calendario (fetch desde JavaScript).
 */
final class ApiController
{
    private function shiftInput(): array
    {
        $data = [
            'id'         => (int)input('id', 0) ?: null,
            'user_id'    => (int)input('user_id', 0) ?: null,
            'date'       => (string)input('date', ''),
            'start_time' => (string)input('start_time', ''),
            'end_time'   => (string)input('end_time', ''),
            'position'   => (string)input('position', 'Barista'),
        ];
        if (!valid_date($data['date']) || !valid_time($data['start_time']) || !valid_time($data['end_time'])) {
            json(['ok' => false, 'errors' => ['Completa fecha, hora de inicio y hora de término.'], 'warnings' => [], 'success' => []], 422);
        }
        return $data;
    }

    private function requireAdmin(): void
    {
        $u = Auth::user();
        if (!$u || $u['role'] !== 'admin') {
            json(['ok' => false, 'errors' => ['No autorizado.']], 403);
        }
    }

    public function validateShift(): void
    {
        $this->requireAdmin();
        json(ShiftService::check($this->shiftInput()));
    }

    public function saveShift(): void
    {
        $this->requireAdmin();
        $data = $this->shiftInput();
        $result = ShiftService::save($data, Auth::id());
        json($result, $result['ok'] ? 200 : 422);
    }

    public function deleteShift(): void
    {
        $this->requireAdmin();
        $id = (int)input('id');
        $shift = DB::one('SELECT * FROM shifts WHERE id = ?', [$id]);
        if (!$shift) {
            json(['ok' => false, 'errors' => ['El turno no existe.']], 404);
        }
        DB::exec('DELETE FROM shifts WHERE id = ?', [$id]);
        log_history($id, 'eliminar', "{$shift['date']} {$shift['start_time']}-{$shift['end_time']}", Auth::id());
        if ($shift['user_id'] && (int)$shift['published'] === 1) {
            notify((int)$shift['user_id'], 'Se eliminó tu turno del ' . fecha_corta($shift['date']) . '.', 'worker/shifts');
        }
        json(['ok' => true]);
    }

    /** Validación previa de una solicitud de cambio del trabajador. */
    public function validateRequest(): void
    {
        $u = Auth::user();
        if (!$u || $u['role'] !== 'worker') {
            json(['ok' => false, 'errors' => ['No autorizado.']], 403);
        }
        $shift = DB::one('SELECT id FROM shifts WHERE id = ? AND user_id = ?', [(int)input('shift_id'), $u['id']]);
        $date = (string)input('new_date', '');
        $start = (string)input('new_start', '');
        $end = (string)input('new_end', '');
        if (!$shift || !valid_date($date) || !valid_time($start) || !valid_time($end)) {
            json(['ok' => false, 'errors' => ['Completa la nueva fecha y horario.'], 'warnings' => [], 'success' => []]);
        }
        json(ShiftService::check(['id' => $shift['id'], 'user_id' => $u['id'], 'date' => $date, 'start_time' => $start, 'end_time' => $end]));
    }
}
