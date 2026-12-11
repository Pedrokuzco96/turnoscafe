<?php
declare(strict_types=1);

namespace TurnosCafe\Controllers;

use TurnosCafe\Auth;
use TurnosCafe\Database as DB;
use TurnosCafe\ShiftService;
use TurnosCafe\ShiftValidator;

/**
 * Perfil Administrador: dashboard, calendario, trabajadores, disponibilidad,
 * solicitudes de cambio, asistencia e historial.
 */
final class AdminController
{
    private array $user;

    public function __construct()
    {
        $this->user = Auth::require('admin');
    }

    private function week(): string
    {
        $w = $_GET['week'] ?? today();
        return week_range(valid_date($w) ? $w : today())[0];
    }

    public function dashboard(): void
    {
        $week = $this->week();
        [$from, $to] = week_range($week);

        $shifts = DB::all(
            'SELECT s.*, u.name FROM shifts s LEFT JOIN users u ON u.id = s.user_id WHERE s.date BETWEEN ? AND ? ORDER BY s.date, s.start_time',
            [$from, $to]
        );
        $total = count($shifts);
        $covered = count(array_filter($shifts, fn($s) => $s['user_id'] !== null));
        $hours = array_sum(array_map(fn($s) => ShiftValidator::hoursBetween($s['start_time'], $s['end_time']), $shifts));
        $pending = (int)DB::value("SELECT COUNT(*) FROM change_requests WHERE status = 'pendiente'");

        // Choques actuales (no deberían existir: el sistema los bloquea al guardar).
        $conflicts = 0;
        $byWorkerDay = [];
        foreach ($shifts as $s) {
            if ($s['user_id']) {
                $byWorkerDay[$s['user_id'] . '|' . $s['date']][] = $s;
            }
        }
        foreach ($byWorkerDay as $list) {
            for ($i = 0; $i < count($list); $i++) {
                for ($j = $i + 1; $j < count($list); $j++) {
                    if (ShiftValidator::overlaps(
                        ShiftValidator::toMinutes($list[$i]['start_time']), ShiftValidator::toMinutes($list[$i]['end_time']),
                        ShiftValidator::toMinutes($list[$j]['start_time']), ShiftValidator::toMinutes($list[$j]['end_time'])
                    )) {
                        $conflicts++;
                    }
                }
            }
        }

        // Cobertura por día: turnos requeridos vs asignados.
        $coverage = [];
        foreach (week_days($week) as $i => $day) {
            $dayShifts = array_filter($shifts, fn($s) => $s['date'] === $day);
            $coverage[] = [
                'label' => DIAS[$i],
                'required' => count($dayShifts),
                'assigned' => count(array_filter($dayShifts, fn($s) => $s['user_id'] !== null)),
            ];
        }

        $todayShifts = DB::all(
            'SELECT s.*, u.name, a.check_in, a.check_out FROM shifts s
             LEFT JOIN users u ON u.id = s.user_id LEFT JOIN attendance a ON a.shift_id = s.id
             WHERE s.date = ? ORDER BY s.start_time',
            [today()]
        );

        $recentRequests = DB::all(
            "SELECT r.*, u.name, s.date, s.start_time, s.end_time FROM change_requests r
             JOIN users u ON u.id = r.user_id JOIN shifts s ON s.id = r.shift_id
             WHERE r.status = 'pendiente' ORDER BY r.created_at DESC LIMIT 4"
        );

        view('admin/dashboard', compact('week', 'total', 'covered', 'hours', 'pending', 'conflicts', 'coverage', 'todayShifts', 'recentRequests') + [
            'title' => 'Resumen semanal', 'active' => 'dashboard',
        ]);
    }

    public function calendar(): void
    {
        $week = $this->week();
        [$from, $to] = week_range($week);
        $days = week_days($week);

        $workers = DB::all("SELECT id, name, position, max_weekly_hours, active FROM users WHERE role = 'worker' ORDER BY active DESC, name");
        $shifts = DB::all(
            'SELECT s.*, u.name FROM shifts s LEFT JOIN users u ON u.id = s.user_id WHERE s.date BETWEEN ? AND ? ORDER BY s.start_time',
            [$from, $to]
        );

        $weekHours = [];
        foreach ($shifts as $s) {
            if ($s['user_id']) {
                $weekHours[$s['user_id']] = ($weekHours[$s['user_id']] ?? 0) + ShiftValidator::hoursBetween($s['start_time'], $s['end_time']);
            }
        }

        $availability = [];
        foreach (DB::all('SELECT user_id, date, slot FROM availability WHERE date BETWEEN ? AND ?', [$from, $to]) as $a) {
            $availability[$a['user_id']][$a['date']][] = $a['slot'];
        }

        $unpublished = count(array_filter($shifts, fn($s) => (int)$s['published'] === 0));
        $prev = (new \DateTimeImmutable($week))->modify('-7 days')->format('Y-m-d');
        $next = (new \DateTimeImmutable($week))->modify('+7 days')->format('Y-m-d');

        view('admin/calendar', compact('week', 'days', 'workers', 'shifts', 'weekHours', 'availability', 'unpublished', 'prev', 'next') + [
            'title' => 'Calendario de turnos', 'active' => 'calendar',
            'positions' => ['Barista', 'Cajero', 'Mesero', 'Cocina'],
        ]);
    }

    public function publish(): void
    {
        $week = valid_date(input('week')) ? input('week') : today();
        $n = ShiftService::publishWeek(week_range($week)[0], Auth::id());
        flash('success', $n > 0 ? "Horario publicado: $n turnos notificados al equipo." : 'No había turnos pendientes de publicar.');
        redirect('admin/calendar', ['week' => $week]);
    }

    public function workers(): void
    {
        [$from, $to] = week_range(today());
        $workers = DB::all(
            "SELECT u.*,
               (SELECT COUNT(*) FROM availability a WHERE a.user_id = u.id AND a.date BETWEEN ? AND ?) AS slots,
               (SELECT COUNT(*) FROM shifts s WHERE s.user_id = u.id AND s.date BETWEEN ? AND ?) AS shifts
             FROM users u WHERE u.role = 'worker' ORDER BY u.active DESC, u.name",
            [$from, $to, $from, $to]
        );
        $hours = [];
        foreach (DB::all('SELECT user_id, start_time, end_time FROM shifts WHERE user_id IS NOT NULL AND date BETWEEN ? AND ?', [$from, $to]) as $s) {
            $hours[$s['user_id']] = ($hours[$s['user_id']] ?? 0) + ShiftValidator::hoursBetween($s['start_time'], $s['end_time']);
        }
        $edit = isset($_GET['edit']) ? DB::one("SELECT * FROM users WHERE id = ? AND role = 'worker'", [(int)$_GET['edit']]) : null;

        view('admin/workers', compact('workers', 'hours', 'edit') + ['title' => 'Trabajadores', 'active' => 'workers']);
    }

    public function saveWorker(): void
    {
        $id = (int)input('id', 0);
        $name = (string)input('name', '');
        $email = mb_strtolower((string)input('email', ''));
        $position = (string)input('position', '');
        $phone = (string)input('phone', '');
        $max = (int)input('max_weekly_hours', 20);
        $password = (string)input('password', '');

        $errors = [];
        if (mb_strlen($name) < 3) $errors[] = 'El nombre debe tener al menos 3 caracteres.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'El correo no es válido.';
        if ($max < 1 || $max > 30) $errors[] = 'La jornada part-time debe estar entre 1 y 30 horas semanales.';
        if (!$id && strlen($password) < 8) $errors[] = 'La contraseña inicial debe tener al menos 8 caracteres.';
        if (DB::value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $id])) $errors[] = 'Ya existe un usuario con ese correo.';

        if ($errors) {
            foreach ($errors as $err) flash('error', $err);
            redirect('admin/workers', $id ? ['edit' => $id] : []);
        }

        if ($id) {
            DB::exec('UPDATE users SET name = ?, email = ?, position = ?, phone = ?, max_weekly_hours = ? WHERE id = ? AND role = ?',
                [$name, $email, $position, $phone, $max, $id, 'worker']);
            if ($password !== '') {
                DB::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('success', "Datos de $name actualizados.");
        } else {
            DB::exec('INSERT INTO users (name, email, password_hash, role, position, phone, max_weekly_hours, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)',
                [$name, $email, password_hash($password, PASSWORD_DEFAULT), 'worker', $position, $phone, $max, now()]);
            notify(DB::lastId(), 'Bienvenido/a a TurnosCafé. Registra tu disponibilidad semanal.', 'worker/availability');
            flash('success', "$name fue agregado/a al equipo.");
        }
        redirect('admin/workers');
    }

    public function toggleWorker(): void
    {
        $id = (int)input('id');
        $w = DB::one("SELECT name, active FROM users WHERE id = ? AND role = 'worker'", [$id]);
        if ($w) {
            DB::exec('UPDATE users SET active = ? WHERE id = ?', [$w['active'] ? 0 : 1, $id]);
            flash('success', $w['active'] ? "{$w['name']} fue desactivado/a." : "{$w['name']} fue reactivado/a.");
        }
        redirect('admin/workers');
    }

    public function availability(): void
    {
        $week = $this->week();
        [$from, $to] = week_range($week);
        $days = week_days($week);
        $workers = DB::all("SELECT id, name, position FROM users WHERE role = 'worker' AND active = 1 ORDER BY name");
        $grid = [];
        foreach (DB::all('SELECT user_id, date, slot FROM availability WHERE date BETWEEN ? AND ?', [$from, $to]) as $a) {
            $grid[$a['user_id']][$a['date']][$a['slot']] = true;
        }
        $notes = [];
        foreach (DB::all('SELECT user_id, comment, submitted_at FROM availability_notes WHERE week_start = ?', [$from]) as $n) {
            $notes[$n['user_id']] = $n;
        }
        $prev = (new \DateTimeImmutable($week))->modify('-7 days')->format('Y-m-d');
        $next = (new \DateTimeImmutable($week))->modify('+7 days')->format('Y-m-d');
        view('admin/availability', compact('week', 'days', 'workers', 'grid', 'notes', 'prev', 'next') + ['title' => 'Disponibilidad del equipo', 'active' => 'availability']);
    }

    public function requests(): void
    {
        $tab = in_array($_GET['tab'] ?? '', ['aprobada', 'rechazada'], true) ? $_GET['tab'] : 'pendiente';
        $requests = DB::all(
            'SELECT r.*, u.name, u.position AS worker_position, s.date, s.start_time, s.end_time, s.position
             FROM change_requests r JOIN users u ON u.id = r.user_id JOIN shifts s ON s.id = r.shift_id
             WHERE r.status = ? ORDER BY r.created_at DESC',
            [$tab]
        );
        foreach ($requests as &$r) {
            if ($r['status'] === 'pendiente' && $r['type'] === 'cambio') {
                $r['check'] = ShiftService::check([
                    'id' => $r['shift_id'], 'user_id' => $r['user_id'], 'date' => $r['new_date'],
                    'start_time' => $r['new_start'], 'end_time' => $r['new_end'],
                ]);
            }
        }
        unset($r);
        $counts = [];
        foreach (DB::all('SELECT status, COUNT(*) AS n FROM change_requests GROUP BY status') as $c) {
            $counts[$c['status']] = (int)$c['n'];
        }
        view('admin/requests', compact('requests', 'tab', 'counts') + ['title' => 'Solicitudes de cambio', 'active' => 'requests']);
    }

    public function resolveRequest(): void
    {
        $id = (int)input('id');
        $decision = input('decision') === 'aprobar' ? 'aprobada' : 'rechazada';
        $comment = mb_substr((string)input('comment', ''), 0, 255);

        $req = DB::one("SELECT r.*, s.date, s.start_time, s.end_time, s.position FROM change_requests r JOIN shifts s ON s.id = r.shift_id WHERE r.id = ? AND r.status = 'pendiente'", [$id]);
        if (!$req) {
            flash('error', 'La solicitud ya fue resuelta o no existe.');
            redirect('admin/requests');
        }

        if ($decision === 'aprobada') {
            if ($req['type'] === 'cambio') {
                $result = ShiftService::save([
                    'id' => $req['shift_id'], 'user_id' => $req['user_id'], 'date' => $req['new_date'],
                    'start_time' => $req['new_start'], 'end_time' => $req['new_end'], 'position' => $req['position'],
                ], Auth::id());
                if (!$result['ok']) {
                    flash('error', 'No se puede aprobar: ' . implode(' ', $result['errors']));
                    redirect('admin/requests');
                }
            } else {
                // Liberar turno: queda sin asignar para buscar reemplazo.
                DB::exec('UPDATE shifts SET user_id = NULL, updated_at = ? WHERE id = ?', [now(), $req['shift_id']]);
                log_history((int)$req['shift_id'], 'editar', 'Turno liberado por solicitud aprobada', Auth::id());
            }
        }

        DB::exec('UPDATE change_requests SET status = ?, admin_comment = ?, resolved_at = ?, resolved_by = ? WHERE id = ?',
            [$decision, $comment ?: null, now(), Auth::id(), $id]);
        log_history((int)$req['shift_id'], 'solicitud', "Solicitud #$id $decision", Auth::id());

        $msg = $req['type'] === 'cambio'
            ? sprintf('Tu solicitud de cambio del %s fue %s.', fecha_corta($req['date']), $decision)
            : sprintf('Tu solicitud para liberar el turno del %s fue %s.', fecha_corta($req['date']), $decision);
        notify((int)$req['user_id'], $msg . ($comment ? " Comentario: $comment" : ''), 'worker/requests');

        flash('success', 'Solicitud ' . $decision . ' y trabajador notificado.');
        redirect('admin/requests');
    }

    public function attendance(): void
    {
        $week = $this->week();
        [$from, $to] = week_range($week);
        $rows = DB::all(
            'SELECT s.*, u.name, a.check_in, a.check_out FROM shifts s
             JOIN users u ON u.id = s.user_id LEFT JOIN attendance a ON a.shift_id = s.id
             WHERE s.date BETWEEN ? AND ? ORDER BY s.date, s.start_time',
            [$from, $to]
        );
        $prev = (new \DateTimeImmutable($week))->modify('-7 days')->format('Y-m-d');
        $next = (new \DateTimeImmutable($week))->modify('+7 days')->format('Y-m-d');
        view('admin/attendance', compact('week', 'rows', 'prev', 'next') + ['title' => 'Asistencia', 'active' => 'attendance']);
    }

    public function history(): void
    {
        $rows = DB::all(
            'SELECT h.*, u.name FROM shift_history h LEFT JOIN users u ON u.id = h.user_id ORDER BY h.id DESC LIMIT 100'
        );
        view('admin/history', compact('rows') + ['title' => 'Historial de cambios', 'active' => 'history']);
    }
}
