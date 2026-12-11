<?php
declare(strict_types=1);

namespace TurnosCafe;

/**
 * Motor de validación de turnos (proceso crítico "Operaciones" de la Cadena de Valor).
 *
 * Es una clase pura: no accede a la base de datos, recibe los datos ya consultados.
 * Así puede probarse de forma unitaria (ver tests/ShiftValidatorTest.php).
 *
 * Reglas:
 *  - ERROR (bloquea el guardado):
 *      · hora de término anterior o igual a la de inicio
 *      · trabajador inactivo
 *      · choque con otro turno del mismo trabajador ese día
 *  - ADVERTENCIA (permite guardar, el administrador decide):
 *      · el turno queda fuera de la disponibilidad informada
 *      · se supera la jornada máxima semanal part-time del trabajador
 *  - OK: el turno está dentro de la disponibilidad
 */
final class ShiftValidator
{
    /** Franjas de disponibilidad: mañana, tarde y noche. */
    public const SLOTS = [
        'manana' => ['08:00', '12:00'],
        'tarde'  => ['12:00', '16:00'],
        'noche'  => ['16:00', '20:00'],
    ];

    public const SLOT_LABELS = [
        'manana' => 'Mañana',
        'tarde'  => 'Tarde',
        'noche'  => 'Noche',
    ];

    /**
     * @param array $shift           ['date','start_time','end_time', 'id'?]
     * @param array $worker          ['name','active','max_weekly_hours']
     * @param array $sameDayShifts   turnos del trabajador ese mismo día (pueden incluir el propio turno; se excluye por id)
     * @param array $availableSlots  claves de franja disponibles ese día, ej. ['manana','tarde']
     * @param float $otherWeekHours  horas ya asignadas en la semana, sin contar este turno
     * @return array{ok:bool, errors:string[], warnings:string[], success:string[], hours:float, week_hours:float}
     */
    public static function validate(
        array $shift,
        array $worker,
        array $sameDayShifts,
        array $availableSlots,
        float $otherWeekHours
    ): array {
        $errors = [];
        $warnings = [];
        $success = [];

        $start = self::toMinutes($shift['start_time']);
        $end = self::toMinutes($shift['end_time']);
        $hours = max(0, $end - $start) / 60;

        if ($end <= $start) {
            $errors[] = 'La hora de término debe ser posterior a la hora de inicio.';
        }

        if (empty($worker['active'])) {
            $errors[] = sprintf('%s está desactivado y no puede recibir turnos.', $worker['name']);
        }

        // 1) Choques de horario con otros turnos del mismo trabajador.
        foreach ($sameDayShifts as $other) {
            if (isset($shift['id'], $other['id']) && (int)$shift['id'] === (int)$other['id']) {
                continue;
            }
            if (self::overlaps($start, $end, self::toMinutes($other['start_time']), self::toMinutes($other['end_time']))) {
                $errors[] = sprintf(
                    'Choque de horario: %s ya tiene turno de %s a %s ese día.',
                    $worker['name'], $other['start_time'], $other['end_time']
                );
            }
        }

        // 2) Disponibilidad informada por el trabajador.
        if ($end > $start) {
            if (self::coveredBySlots($start, $end, $availableSlots)) {
                $success[] = 'Dentro de la disponibilidad informada por el trabajador.';
            } elseif (empty($availableSlots)) {
                $warnings[] = 'El trabajador no informó disponibilidad para este día.';
            } else {
                $ordered = array_values(array_intersect(array_keys(self::SLOTS), $availableSlots));
                $labels = array_map(fn($s) => self::SLOT_LABELS[$s], $ordered);
                $warnings[] = 'Fuera de su disponibilidad (disponible: ' . implode(', ', $labels) . ').';
            }
        }

        // 3) Límite semanal part-time.
        $weekHours = $otherWeekHours + $hours;
        $max = (float)($worker['max_weekly_hours'] ?? 20);
        if ($weekHours > $max) {
            $warnings[] = sprintf(
                'Límite semanal part-time: %s h asignadas + %s h = %s h (máximo %s h).',
                self::fmt($otherWeekHours), self::fmt($hours), self::fmt($weekHours), self::fmt($max)
            );
        }

        return [
            'ok'         => empty($errors),
            'errors'     => $errors,
            'warnings'   => $warnings,
            'success'    => $success,
            'hours'      => $hours,
            'week_hours' => $weekHours,
        ];
    }

    public static function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($hhmm, 0, 5)));
        return $h * 60 + $m;
    }

    public static function overlaps(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        return $aStart < $bEnd && $bStart < $aEnd;
    }

    /** ¿El intervalo [start,end) queda completamente cubierto por las franjas indicadas? */
    public static function coveredBySlots(int $start, int $end, array $slots): bool
    {
        $intervals = [];
        foreach ($slots as $slot) {
            if (isset(self::SLOTS[$slot])) {
                $intervals[] = [self::toMinutes(self::SLOTS[$slot][0]), self::toMinutes(self::SLOTS[$slot][1])];
            }
        }
        if (!$intervals) {
            return false;
        }
        usort($intervals, fn($a, $b) => $a[0] <=> $b[0]);

        // Une franjas contiguas (ej. mañana + tarde = 08:00-16:00).
        $merged = [array_shift($intervals)];
        foreach ($intervals as [$s, $e]) {
            $last = &$merged[count($merged) - 1];
            if ($s <= $last[1]) {
                $last[1] = max($last[1], $e);
            } else {
                $merged[] = [$s, $e];
            }
            unset($last);
        }
        foreach ($merged as [$s, $e]) {
            if ($start >= $s && $end <= $e) {
                return true;
            }
        }
        return false;
    }

    public static function hoursBetween(string $start, string $end): float
    {
        return max(0, self::toMinutes($end) - self::toMinutes($start)) / 60;
    }

    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
    }
}
