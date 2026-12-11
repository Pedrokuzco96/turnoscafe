<?php
declare(strict_types=1);

namespace TurnosCafe\Controllers;

use TurnosCafe\Auth;
use TurnosCafe\Database as DB;
use TurnosCafe\ShiftService;
use TurnosCafe\ShiftValidator;

/**
 * Perfil Trabajador (web responsiva / móvil): mis turnos y asistencia,
 * disponibilidad semanal, solicitudes de cambio y notificaciones.
 */
final class WorkerController
{
    public function shifts(): void
    {
        $user = Auth::require('worker');
        $week = valid_date($_GET['week'] ?? null) ? week_range($_GET['week'])[0] : week_range(today())[0];
        [$from, $to] = week_range($week);

        $shifts = DB::all(
            'SELECT s.*, a.check_in, a.check_out,
               (SELECT status FROM change_requests r WHERE r.shift_id = s.id ORDER BY r.id DESC LIMIT 1) AS request_status
             FROM shifts s LEFT JOIN attendance a ON a.shift_id = s.id
             WHERE s.user_id = ? AND s.published = 1 AND s.date BETWEEN ? AND ? ORDER BY s.date, s.start_time',
            [$user['id'], $from, $to]
        );
        $next = DB::one(
            "SELECT s.*, a.check_in, a.check_out FROM shifts s LEFT JOIN attendance a ON a.shift_id = s.id
             WHERE s.user_id = ? AND s.published = 1 AND (s.date > ? OR (s.date = ? AND s.end_time > ?))
             ORDER BY s.date, s.start_time LIMIT 1",
            [$user['id'], today(), today(), date('H:i')]
        );
        $weekHours = array_sum(array_map(fn($s) => ShiftValidator::hoursBetween($s['start_time'], $s['end_time']), $shifts));

        $canCheckIn = $canCheckOut = false;
        if ($next && $next['date'] === today()) {
            $now = ShiftValidator::toMinutes(date('H:i'));
            $start = ShiftValidator::toMinutes($next['start_time']);
            $end = ShiftValidator::toMinutes($next['end_time']);
            $canCheckIn = !$next['check_in'] && $now >= $start - (int)config('checkin_window_minutes', 15) && $now < $end;
            $canCheckOut = $next['check_in'] && !$next['check_out'];
        }

        view('worker/shifts', compact('user', 'week', 'shifts', 'next', 'weekHours', 'canCheckIn', 'canCheckOut') + [
            'title' => 'Mis turnos', 'active' => 'shifts', 'mobile' => true,
            'prev' => (new \DateTimeImmutable($week))->modify('-7 days')->format('Y-m-d'),
            'nextWeek' => (new \DateTimeImmutable($week))->modify('+7 days')->format('Y-m-d'),
        ]);
    }

    public function attendance(): void
    {
        $user = Auth::require('worker');
        $shift = DB::one('SELECT s.*, a.id AS att_id, a.check_in, a.check_out FROM shifts s LEFT JOIN attendance a ON a.shift_id = s.id WHERE s.id = ? AND s.user_id = ?',
            [(int)input('shift_id'), $user['id']]);

        if (!$shift || $shift['date'] !== today()) {
            flash('error', 'Solo puedes marcar asistencia en un turno tuyo del día de hoy.');
            redirect('worker/shifts');
        }

        $now = ShiftValidator::toMinutes(date('H:i'));
        if (input('action') === 'in') {
            $window = (int)config('checkin_window_minutes', 15);
            if ($shift['check_in']) {
                flash('error', 'La entrada ya estaba registrada.');
            } elseif ($now < ShiftValidator::toMinutes($shift['start_time']) - $window) {
                flash('error', "La entrada se habilita $window minutos antes del inicio del turno.");
            } else {
                DB::exec('INSERT INTO attendance (shift_id, check_in) VALUES (?, ?)', [$shift['id'], now()]);
                flash('success', 'Entrada registrada a las ' . date('H:i') . '.');
            }
        } else {
            if (!$shift['check_in'] || $shift['check_out']) {
                flash('error', 'No hay una entrada abierta para registrar la salida.');
            } else {
                DB::exec('UPDATE attendance SET check_out = ? WHERE id = ?', [now(), $shift['att_id']]);
                flash('success', 'Salida registrada a las ' . date('H:i') . '.');
            }
        }
        redirect('worker/shifts');
    }

    /** ¿Se puede editar la disponibilidad de esa semana? Cierra el día límite de la semana anterior. */
    private function availabilityOpen(string $weekStart): bool
    {
        $deadline = (new \DateTimeImmutable($weekStart))
            ->modify('-7 days')
            ->modify('+' . ((int)config('availability_deadline_day', 5) - 1) . ' days')
            ->setTime(23, 59, 59);
        return new \DateTimeImmutable() <= $deadline;
    }

    public function availability(): void
    {
        $user = Auth::require('worker');
        $default = (new \DateTimeImmutable(week_range(today())[0]))->modify('+7 days')->format('Y-m-d');
        $week = valid_date($_GET['week'] ?? null) ? week_range($_GET['week'])[0] : $default;
        [$from, $to] = week_range($week);

        $selected = [];
        foreach (DB::all('SELECT date, slot FROM availability WHERE user_id = ? AND date BETWEEN ? AND ?', [$user['id'], $from, $to]) as $a) {
            $selected[$a['date']][$a['slot']] = true;
        }
        $note = DB::one('SELECT * FROM availability_notes WHERE user_id = ? AND week_start = ?', [$user['id'], $from]);
        $open = $this->availabilityOpen($week);
        $deadline = (new \DateTimeImmutable($week))->modify('-7 days')->modify('+' . ((int)config('availability_deadline_day', 5) - 1) . ' days')->format('Y-m-d');

        view('worker/availability', compact('user', 'week', 'selected', 'note', 'open', 'deadline') + [
            'title' => 'Mi disponibilidad', 'active' => 'availability', 'mobile' => true,
            'days' => week_days($week),
            'prev' => (new \DateTimeImmutable($week))->modify('-7 days')->format('Y-m-d'),
            'nextWeek' => (new \DateTimeImmutable($week))->modify('+7 days')->format('Y-m-d'),
        ]);
    }

    public function saveAvailability(): void
    {
        $user = Auth::require('worker');
        $week = valid_date(input('week')) ? week_range(input('week'))[0] : null;
        if (!$week || !$this->availabilityOpen($week)) {
            flash('error', 'El plazo para esta semana ya cerró. Para cambios usa una solicitud de cambio de turno.');
            redirect('worker/availability', $week ? ['week' => $week] : []);
        }
        [$from, $to] = week_range($week);
        $days = week_days($week);
        $slots = $_POST['slots'] ?? [];

        DB::pdo()->beginTransaction();
        DB::exec('DELETE FROM availability WHERE user_id = ? AND date BETWEEN ? AND ?', [$user['id'], $from, $to]);
        $count = 0;
        foreach ($slots as $date => $daySlots) {
            if (!in_array($date, $days, true) || !is_array($daySlots)) continue;
            foreach ($daySlots as $slot) {
                if (isset(ShiftValidator::SLOTS[$slot])) {
                    DB::exec('INSERT INTO availability (user_id, date, slot) VALUES (?, ?, ?)', [$user['id'], $date, $slot]);
                    $count++;
                }
            }
        }
        DB::exec('DELETE FROM availability_notes WHERE user_id = ? AND week_start = ?', [$user['id'], $from]);
        DB::exec('INSERT INTO availability_notes (user_id, week_start, comment, submitted_at) VALUES (?, ?, ?, ?)',
            [$user['id'], $from, mb_substr((string)input('comment', ''), 0, 255) ?: null, now()]);
        DB::pdo()->commit();

        flash('success', "Disponibilidad guardada: $count bloques (" . horas($count * 4) . ' disponibles).');
        redirect('worker/availability', ['week' => $week]);
    }

    public function requestForm(): void
    {
        $user = Auth::require('worker');
        $shifts = DB::all(
            "SELECT s.* FROM shifts s WHERE s.user_id = ? AND s.published = 1 AND s.date >= ?
               AND NOT EXISTS (SELECT 1 FROM change_requests r WHERE r.shift_id = s.id AND r.status = 'pendiente')
             ORDER BY s.date, s.start_time",
            [$user['id'], today()]
        );
        $selected = (int)($_GET['shift'] ?? ($shifts[0]['id'] ?? 0));
        view('worker/request', compact('user', 'shifts', 'selected') + ['title' => 'Solicitar cambio', 'active' => 'requests', 'mobile' => true]);
    }

    public function createRequest(): void
    {
        $user = Auth::require('worker');
        $shift = DB::one('SELECT * FROM shifts WHERE id = ? AND user_id = ? AND date >= ?', [(int)input('shift_id'), $user['id'], today()]);
        $type = input('type') === 'liberar' ? 'liberar' : 'cambio';
        $reason = mb_substr((string)input('reason', ''), 0, 255);

        if (!$shift) {
            flash('error', 'Selecciona un turno válido.');
            redirect('worker/request');
        }
        if (mb_strlen($reason) < 5) {
            flash('error', 'Indica el motivo de la solicitud.');
            redirect('worker/request', ['shift' => $shift['id']]);
        }
        if (DB::value("SELECT COUNT(*) FROM change_requests WHERE shift_id = ? AND status = 'pendiente'", [$shift['id']])) {
            flash('error', 'Ya tienes una solicitud pendiente para ese turno.');
            redirect('worker/requests');
        }

        $newDate = $newStart = $newEnd = null;
        if ($type === 'cambio') {
            $newDate = input('new_date');
            $newStart = input('new_start');
            $newEnd = input('new_end');
            if (!valid_date($newDate) || !valid_time($newStart) || !valid_time($newEnd) || $newDate < today()) {
                flash('error', 'Indica una fecha y horario válidos para el cambio.');
                redirect('worker/request', ['shift' => $shift['id']]);
            }
            // Validación previa: no se envían solicitudes que generen choques.
            $check = ShiftService::check(['id' => $shift['id'], 'user_id' => $user['id'], 'date' => $newDate, 'start_time' => $newStart, 'end_time' => $newEnd]);
            if (!$check['ok']) {
                flash('error', implode(' ', $check['errors']));
                redirect('worker/request', ['shift' => $shift['id']]);
            }
        }

        DB::exec(
            'INSERT INTO change_requests (shift_id, user_id, type, new_date, new_start, new_end, reason, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$shift['id'], $user['id'], $type, $newDate, $newStart, $newEnd, $reason, 'pendiente', now()]
        );
        log_history((int)$shift['id'], 'solicitud', "Nueva solicitud ($type) de {$user['name']}", (int)$user['id']);
        foreach (DB::all("SELECT id FROM users WHERE role = 'admin' AND active = 1") as $admin) {
            notify((int)$admin['id'], "{$user['name']} solicitó " . ($type === 'cambio' ? 'un cambio de turno.' : 'liberar un turno.'), 'admin/requests');
        }
        flash('success', 'Solicitud enviada. Te avisaremos cuando el administrador la revise.');
        redirect('worker/requests');
    }

    public function requests(): void
    {
        $user = Auth::require('worker');
        $tab = in_array($_GET['tab'] ?? '', ['pendiente', 'resueltas'], true) ? $_GET['tab'] : 'todas';
        $where = match ($tab) {
            'pendiente' => "AND r.status = 'pendiente'",
            'resueltas' => "AND r.status <> 'pendiente'",
            default => '',
        };
        $requests = DB::all(
            "SELECT r.*, s.date, s.start_time, s.end_time, a.name AS admin_name FROM change_requests r
             JOIN shifts s ON s.id = r.shift_id LEFT JOIN users a ON a.id = r.resolved_by
             WHERE r.user_id = ? $where ORDER BY r.created_at DESC",
            [$user['id']]
        );
        $latest = DB::one("SELECT * FROM notifications WHERE user_id = ? AND read_at IS NULL AND link = 'worker/requests' ORDER BY id DESC LIMIT 1", [$user['id']]);
        view('worker/requests', compact('user', 'requests', 'tab', 'latest') + ['title' => 'Mis solicitudes', 'active' => 'requests', 'mobile' => true]);
    }

    public function notifications(): void
    {
        $user = Auth::user() ?? redirect('login');
        $items = DB::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$user['id']]);
        view('notifications', compact('user', 'items') + [
            'title' => 'Notificaciones', 'active' => 'notifications', 'mobile' => $user['role'] === 'worker',
        ]);
    }

    public function markRead(): void
    {
        $user = Auth::user() ?? redirect('login');
        DB::exec('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [now(), $user['id']]);
        redirect('notifications');
    }
}
