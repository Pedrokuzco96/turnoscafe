<?php
declare(strict_types=1);

/**
 * Ejecutor de pruebas mínimo (sin dependencias externas).
 *   php tests/run.php
 */

require __DIR__ . '/../src/ShiftValidator.php';

$GLOBALS['passed'] = 0;
$GLOBALS['failed'] = [];

function test(string $name, callable $fn): void
{
    try {
        $fn();
        $GLOBALS['passed']++;
        echo "  ✓ $name\n";
    } catch (Throwable $e) {
        $GLOBALS['failed'][] = $name;
        echo "  ✕ $name\n      → {$e->getMessage()}\n";
    }
}

function assert_true(bool $cond, string $msg = 'Se esperaba verdadero'): void
{
    if (!$cond) throw new RuntimeException($msg);
}

function assert_same(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException('Esperado ' . var_export($expected, true) . ', obtenido ' . var_export($actual, true));
    }
}

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    echo "\n" . basename($file) . "\n";
    require $file;
}

$total = $GLOBALS['passed'] + count($GLOBALS['failed']);
echo "\n{$GLOBALS['passed']} de $total pruebas aprobadas.\n";
exit($GLOBALS['failed'] ? 1 : 0);
