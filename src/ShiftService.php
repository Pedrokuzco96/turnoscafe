<?php
declare(strict_types=1);

namespace TurnosCafe;

/**
 * Operaciones de turnos con acceso a datos: consulta lo necesario,
 * delega las reglas en ShiftValidator y deja trazabilidad.
 */
final class ShiftService
{
    /** Valida un turno propuesto contra la base de datos. */
    public static function check(array $shift): array
    {
        if (empty($shift['user_id'])) {
            // Turno sin asignar: solo se valida el rango horario.
            $ok = ShiftValidator::toMinutes($shift['end_time']) > ShiftValidator::toMinutes($shift['start_time']);
            return [
                'ok' => $ok,
                'errors' => $ok ? [] : ['La hora de término debe ser posterior a la hora de inicio.'],
                'warnings' => ['Turno sin trabajador asignado: aparecerá como "Falta personal".'],
                'success' => [],
                'hours' => ShiftValidator::hoursBetween($shift['start_time'], $shift['end_time']),
                'week_hours' => 0,
            ];
        }

        $worker = Database::one('SELECT id, name, active, max_weekly_hours FROM users WHERE id = ?', [$shift['user_id']]);
        if (!$worker) {
            return ['ok' => false, 'errors' => ['El trabajador no existe.'], 'warnings' => [], 'success' => [], 'hours' => 0, 'week_hours' => 0];
        }

        $sameDay = Database::all(
            'SELECT id, start_time, end_time FROM shifts WHERE user_id = ? AND date = ?',
            [$shift['user_id'], $shift['date']]
        );

        $slots = array_column(Database::all(
            'SELECT slot FROM availability WHERE user_id = ? AND date = ?',
            [$shift['user_id'], $shift['date']]
        ), 'slot');

        [$weekStart, $weekEnd] = week_range($shift['date']);
        $weekShifts = Database::all(
            'SELECT id, start_time, end_time FROM shifts WHERE user_id = ? AND date BETWEEN ? AND ?',
            [$shift['user_id'], $weekStart, $weekEnd]
        );
        $otherHours = 0.0;
        foreach ($weekShifts as $ws) {
            if (!empty($shift['id']) && (int)$ws['id'] === (int)$shift['id']) {
                continue;
            }
            $otherHours += ShiftValidator::hoursBetween($ws['start_time'], $ws['end_time']);
        }

        return ShiftValidator::validate($shift, $worker, $sameDay, $slots, $otherHours);
    }

    /** Crea o actualiza un turno si la validación no tiene errores. */
    public static function save(array $data, int $actorId): array
    {
        $result = self::check($data);
        if (!$result['ok']) {
            return $result;
        }

        if (!empty($data['id'])) {
            $before = Database::one('SELECT * FROM shifts WHERE id = ?', [$data['id']]);
            Database::exec(
                'UPDATE shifts SET user_id = ?, date = ?, start_time = ?, end_time = ?, position = ?, updated_at = ? WHERE id = ?',
                [$data['user_id'] ?: null, $data['date'], $data['start_time'], $data['end_time'], $data['position'], now(), $data['id']]
            );
            $result['id'] = (int)$data['id'];
            log_history($result['id'], 'editar', sprintf(
                '%s %s-%s → %s %s-%s', $before['date'] ?? '', $before['start_time'] ?? '', $before['end_time'] ?? '',
                $data['date'], $data['start_time'], $data['end_time']
            ), $actorId);

            if ($before && (int)$before['published'] === 1 && !empty($data['user_id'])) {
                notify((int)$data['user_id'], sprintf(
                    'Tu turno fue modificado: %s de %s a %s.', fecha_corta($data['date']), $data['start_time'], $data['end_time']
                ), 'worker/shifts');
            }
        } else {
            Database::exec(
                'INSERT INTO shifts (user_id, date, start_time, end_time, position, published, created_by, created_at) VALUES (?, ?, ?, ?, ?, 0, ?, ?)',
                [$data['user_id'] ?: null, $data['date'], $data['start_time'], $data['end_time'], $data['position'], $actorId, now()]
            );
            $result['id'] = Database::lastId();
            log_history($result['id'], 'crear', sprintf('%s %s-%s', $data['date'], $data['start_time'], $data['end_time']), $actorId);
        }
        return $result;
    }

    /** Publica todos los turnos de la semana y notifica a cada trabajador. */
    public static function publishWeek(string $weekStart, int $actorId): int
    {
        [$from, $to] = week_range($weekStart);
        $pending = Database::all(
            'SELECT DISTINCT user_id FROM shifts WHERE date BETWEEN ? AND ? AND published = 0 AND user_id IS NOT NULL',
            [$from, $to]
        );
        $count = Database::exec('UPDATE shifts SET published = 1 WHERE date BETWEEN ? AND ? AND published = 0', [$from, $to]);
        foreach ($pending as $row) {
            notify((int)$row['user_id'], sprintf('Se publicó tu horario de la semana del %s.', fecha_corta($from)), 'worker/shifts');
        }
        log_history(null, 'publicar', "Semana $from a $to ($count turnos)", $actorId);
        return $count;
    }
}
