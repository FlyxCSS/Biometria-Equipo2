<?php
/*
 * Nombre: ozono.php
 * Descripción: Lecturas de ozono: validación, guardado y reintentos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$medicion = ['nombre_micro' => $ble, 'tipo' => 'O3', 'valor' => 42, 'unidad' => 'ppb',
    'fecha_hora' => '2026-01-02T12:00:00.123Z', 'latitud' => 39.123456789012345, 'longitud' => -0.3763123456789012, 'simulada' => true];
pedir('POST', '/mediciones', $medicion, $tokens['otro'], 403);
pedir('POST', '/mediciones', $medicion, $tokens['jefe'], 403);
pedir('POST', '/mediciones', '{mal JSON', $tokens['trabajador'], 400);
pedir('POST', '/mediciones', '[]', $tokens['trabajador'], 400);
pedir('POST', '/mediciones', $medicion, $tokens['trabajador'], 415, 'text/plain');
pedir('POST', '/mediciones', str_repeat('x', 16385), $tokens['trabajador'], 413);
$mala = $medicion;
$mala['latitud'] = 91;
pedir('POST', '/mediciones', $mala, $tokens['trabajador'], 422);
comprobar((int)sql('SELECT COUNT(*) FROM MEDICIONES WHERE id_llavero = ?', ["LL-$sufijo"])->fetchColumn() === 0, 'Rechazos sin filas insertadas.');
$guardada = pedir('POST', '/mediciones', $medicion, $tokens['trabajador'], 201);
comprobar($guardada['data']['guardada'] && !$guardada['data']['duplicada'], 'Primera lectura confirmada.');
$reintento = pedir('POST', '/mediciones', $medicion, $tokens['trabajador'], 200);
comprobar($reintento['data']['duplicada'] === true, 'Reintento idempotente.');
comprobar((int)sql('SELECT COUNT(*) FROM MEDICIONES WHERE id_llavero = ?', ["LL-$sufijo"])->fetchColumn() === 1, 'Una sola fila tras reintentar.');
$mala = $medicion;
$mala['valor'] = 43;
pedir('POST', '/mediciones', $mala, $tokens['trabajador'], 409);
