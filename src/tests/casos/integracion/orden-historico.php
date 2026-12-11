<?php
/*
 * Nombre: orden-historico.php
 * Descripción: Orden de captura y conservación del histórico al reasignar.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$fila = sql('SELECT * FROM MEDICIONES WHERE id_llavero = ?', ["LL-$sufijo"])->fetch();
comprobar($fila['fecha_hora'] === '2026-01-02 12:00:00.123' && (int)$fila['valor'] === 42, 'Fecha y valor intactos en MySQL.');
comprobar((float)$fila['latitud'] === $medicion['latitud'] && (float)$fila['longitud'] === $medicion['longitud'], 'Se conserva precisión de coordenadas en los reintentos.');
sql('UPDATE LLAVEROS SET estado = 0 WHERE id_llavero = ?', ["LL-$sufijo"]);
pedir('POST', '/mediciones', $medicion, $tokens['trabajador'], 403);
sql('UPDATE LLAVEROS SET estado = 1 WHERE id_llavero = ?', ["LL-$sufijo"]);

$anterior = $medicion;
$anterior['fecha_hora'] = '2026-01-01T12:00:00.000Z';
$anterior['valor'] = 99;
pedir('POST', '/mediciones', $anterior, $tokens['trabajador'], 201);
$ultima = pedir('GET', '/parques/' . $parques[0] . '/mediciones/ultima', null, $tokens['jefe'], 200);
comprobar($ultima['data']['medicion']['valor'] === 42, 'Orden de captura, no de recepción.');
comprobar($ultima['data']['medicion']['simulada'] === true, 'Procedencia simulada visible.');
$segunda = $medicion;
$segunda['nombre_micro'] = $bleSegundo;
$segunda['fecha_hora'] = '2026-01-03T12:00:00.000Z';
$segunda['valor'] = 55;
pedir('POST', '/mediciones', $segunda, $tokens['segundo'], 201);
$ultima = pedir('GET', '/parques/' . $parques[0] . '/mediciones/ultima', null, $tokens['jefe'], 200);
comprobar($ultima['data']['medicion']['nombre_micro'] === $bleSegundo, 'Última de cualquier llavero.');
$empate = $medicion;
$empate['fecha_hora'] = $segunda['fecha_hora'];
pedir('POST', '/mediciones', $empate, $tokens['trabajador'], 201);
$ultima = pedir('GET', '/parques/' . $parques[0] . '/mediciones/ultima', null, $tokens['jefe'], 200);
comprobar($ultima['data']['medicion']['nombre_micro'] === min($ble, $bleSegundo), 'Empate resuelto de forma estable.');

// Reasignar sin mover el histórico. La FK conserva integridad del nuevo parque.
sql('UPDATE LLAVEROS SET id_usuario = NULL, id_parque = ?, id_organizacion = ? WHERE id_llavero = ?', [$parques[1], $otraOrganizacion, "LL-$sufijo"]);
$otroParque = pedir('GET', '/parques/' . $parques[1] . '/mediciones/ultima', null, $tokens['jefeOtro'], 200);
comprobar($otroParque['data']['medicion'] === null, 'El histórico no migra al reasignar el llavero.');
