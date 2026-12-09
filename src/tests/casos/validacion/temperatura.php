<?php
/*
 * Nombre: temperatura.php
 * Descripción: Comprueba temperaturas con signo, decimales, límites y posición obligatoria.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

$temperatura = array_replace($lectura, ['tipo' => 'TEMPERATURA', 'unidad' => 'C', 'valor' => 29.39,
    'latitud' => 39.4, 'longitud' => -0.3]);
foreach ([29.39, -5.25, -40, 0, 50] as $valor) {
    $valida = array_replace($temperatura, ['valor' => $valor]);
    comprobar(validarMedicion($valida)['valor'] === $valor, 'Temperatura sin perder decimales.');
}
comprobar(validarMedicion(array_replace($temperatura, ['latitud' => 39.4, 'longitud' => -0.3]))['valor'] === 29.39,
    'Temperatura con posición también válida.');
foreach ([['valor', -40.01], ['valor', 50.01], ['valor', 29.391], ['valor', '29.39'],
    ['valor', true], ['valor', INF], ['valor', NAN], ['unidad', 'ppb'], ['latitud', null], ['longitud', null]] as [$campo, $valor]) {
    esperarRechazo(array_replace($temperatura, [$campo => $valor]));
}
esperarRechazo(array_replace($lectura, ['latitud' => null, 'longitud' => null]));
esperarRechazo(array_replace($temperatura, ['latitud' => null, 'longitud' => null]));
