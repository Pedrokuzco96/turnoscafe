<?php
declare(strict_types=1);

/**
 * Pruebas unitarias del motor de validación de turnos.
 * Corresponden a los casos CP-01 a CP-10 de docs/plan-de-pruebas.md.
 */

use TurnosCafe\ShiftValidator as V;

$diego = ['name' => 'Diego Rojas', 'active' => 1, 'max_weekly_hours' => 20];
$turno = fn(string $s, string $e, ?int $id = null) => ['id' => $id, 'date' => '2026-12-14', 'start_time' => $s, 'end_time' => $e];

test('CP-01 Turno dentro de la disponibilidad y sin choques es válido', function () use ($diego, $turno) {
    $r = V::validate($turno('14:00', '18:00'), $diego, [], ['tarde', 'noche'], 8);
    assert_true($r['ok']);
    assert_same([], $r['errors']);
    assert_same([], $r['warnings']);
    assert_same(1, count($r['success']));
});

test('CP-02 Choque con otro turno del mismo día bloquea el guardado', function () use ($diego, $turno) {
    $r = V::validate($turno('16:00', '20:00'), $diego, [['id' => 9, 'start_time' => '14:00', 'end_time' => '18:00']], ['tarde', 'noche'], 4);
    assert_true(!$r['ok']);
    assert_true(str_contains($r['errors'][0], 'Choque de horario'));
});

test('CP-03 Turnos contiguos (14-18 y 18-20) no son choque', function () use ($diego, $turno) {
    $r = V::validate($turno('18:00', '20:00'), $diego, [['id' => 9, 'start_time' => '14:00', 'end_time' => '18:00']], ['tarde', 'noche'], 4);
    assert_true($r['ok']);
});

test('CP-04 Al editar, el turno no choca consigo mismo', function () use ($diego, $turno) {
    $r = V::validate($turno('15:00', '19:00', 9), $diego, [['id' => 9, 'start_time' => '14:00', 'end_time' => '18:00']], ['tarde', 'noche'], 0);
    assert_true($r['ok']);
});

test('CP-05 Hora de término anterior al inicio es error', function () use ($diego, $turno) {
    $r = V::validate($turno('18:00', '10:00'), $diego, [], ['manana'], 0);
    assert_true(!$r['ok']);
    assert_true(str_contains($r['errors'][0], 'posterior'));
});

test('CP-06 Fuera de disponibilidad es advertencia, no error', function () use ($diego, $turno) {
    $r = V::validate($turno('08:00', '12:00'), $diego, [], ['noche'], 0);
    assert_true($r['ok']);
    assert_true(str_contains($r['warnings'][0], 'Fuera de su disponibilidad'));
});

test('CP-07 Sin disponibilidad registrada genera advertencia', function () use ($diego, $turno) {
    $r = V::validate($turno('08:00', '12:00'), $diego, [], [], 0);
    assert_true($r['ok']);
    assert_true(str_contains($r['warnings'][0], 'no informó'));
});

test('CP-08 Superar la jornada semanal part-time genera advertencia', function () use ($diego, $turno) {
    $r = V::validate($turno('14:00', '18:00'), $diego, [], ['tarde', 'noche'], 18);
    assert_true($r['ok']);
    assert_same(22.0, $r['week_hours']);
    assert_true(str_contains(end($r['warnings']), 'Límite semanal'));
});

test('CP-09 Trabajador desactivado no puede recibir turnos', function () use ($turno) {
    $r = V::validate($turno('08:00', '12:00'), ['name' => 'Ex', 'active' => 0, 'max_weekly_hours' => 20], [], ['manana'], 0);
    assert_true(!$r['ok']);
});

test('CP-10 Franjas contiguas se unen (mañana + tarde cubren 10:00-14:00)', function () {
    assert_true(V::coveredBySlots(V::toMinutes('10:00'), V::toMinutes('14:00'), ['manana', 'tarde']));
    assert_true(!V::coveredBySlots(V::toMinutes('10:00'), V::toMinutes('14:00'), ['manana', 'noche']));
});

test('Cálculo de horas entre dos horarios', function () {
    assert_same(4.0, V::hoursBetween('14:00', '18:00'));
    assert_same(1.5, V::hoursBetween('08:00', '09:30'));
});
