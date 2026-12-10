<?php
/*
 * Nombre: ejecutar-tests.php
 * Descripción: Lanza las suites PHP en procesos separados y reúne sus resultados.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require __DIR__ . '/apoyo/Pruebas.php';
$suite = new Pruebas('Resumen general de suites');
$opciones = array_slice($argv, 1);
if (array_diff($opciones, ['--integracion', '--web'])) {
    fwrite(STDERR, "Uso: php src/tests/ejecutar-tests.php [--integracion] [--web]\n");
    exit(1);
}
$integracion = in_array('--integracion', $opciones, true);
$pruebas = [
    ['validaciones-test.php', []],
    ['logica-negocio-test.php', $integracion ? ['--mysql'] : []],
    ['correo-test.php', []],
];
if ($integracion) $pruebas = array_merge($pruebas, [
    ['administracion-test.php', ['--http']], ['organizacion-test.php', []],
    ['jefe-parque-test.php', []], ['paneles-test.php', []], ['soporte-test.php', []], ['recorrido-integracion-test.php', []],
]);
if (in_array('--web', $opciones, true)) $pruebas[] = ['web-test.php', []];
foreach ($pruebas as [$archivo, $opcionesCaso]) {
    $suite->caso($archivo, fn()=> ejecutarSuite($archivo, $opcionesCaso));
}
$suite->terminar();

/** --------------------
 * Diseño lógico: string $archivo, array $opciones --> ejecutarSuite() --> Ninguna (sin retorno).
 * Entrada: string $archivo, array $opciones.
 * Salida: Ninguna (sin retorno).
 * Descripción: Propaga los fallos sin detener las demás suites.
 * -------------------- */
function ejecutarSuite(string $archivo, array $opciones): void {
    $proceso = proc_open([PHP_BINARY, __DIR__ . '/' . $archivo, ...$opciones],
        [0=>['pipe','r'], 1=>STDOUT, 2=>STDERR], $canales, dirname(__DIR__, 2));
    if (!is_resource($proceso)) throw new RuntimeException('No se pudo iniciar PHP.');
    fclose($canales[0]);
    $estado = proc_close($proceso);
    if ($estado === 2) throw new CasoOmitido('La suite tiene escenarios pendientes.');
    comprobar($estado === 0, 'La suite terminó con código ' . $estado . '; revise el diagnóstico anterior.');
}
