<?php
/*
 * Nombre: ozono.php
 * Descripción: Valida fechas, GPS, ozono y correo con entradas válidas, límites y errores.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

$lectura = ['nombre_micro' => 'S-001', 'tipo' => 'O3', 'valor' => 42, 'unidad' => 'ppb',
    'fecha_hora' => '2026-01-02T12:00:00.123Z', 'latitud' => 39.4, 'longitud' => -0.3, 'simulada' => true];
comprobar(validarMedicion($lectura)['fecha_sql'] === '2026-01-02 12:00:00.123', 'Se conservan milisegundos.');
comprobar(fechaJson('2026-01-02 12:00:00.123') === $lectura['fecha_hora'], 'Conversión UTC simétrica.');
foreach ([['valor', -1], ['valor', 501], ['valor', 65535], ['valor', 42.5], ['valor', '42'], ['valor', true],
    ['latitud', 91], ['latitud', null], ['latitud', INF], ['longitud', -181], ['longitud', '0'],
    ['simulada', 1], ['tipo', 'CO2'], ['unidad', 'ppm'], ['nombre_micro', 's-001'],
    ['fecha_hora', '2026-02-30T00:00:00.000Z'], ['fecha_hora', '2026-01-02T12:00:00Z'],
    ['fecha_hora', '2026-01-02T12:00:00.000+01:00'], ['fecha_hora', '9999-01-01T00:00:00.000Z']] as [$campo, $valor]) {
    $invalida = $lectura;
    $invalida[$campo] = $valor;
    esperarRechazo($invalida);
}
$invalida = $lectura;
unset($invalida['latitud']);
esperarRechazo($invalida);
$invalida = $lectura;
$invalida['id_parque'] = 999;
esperarRechazo($invalida);
foreach ([0, 500] as $valor) {
    $limite = $lectura;
    $limite['valor'] = $valor;
    $limite['latitud'] = -90;
    $limite['longitud'] = 180;
    comprobar(validarMedicion($limite)['valor'] === $valor, 'Los extremos técnicos son válidos.');
}
comprobar(validarCorreo(' Julia@example.org ') === 'julia@example.org', 'Correo normalizado.');
