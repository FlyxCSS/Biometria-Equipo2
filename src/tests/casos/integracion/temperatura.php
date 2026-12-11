<?php
/*
 * Nombre: temperatura.php
 * Descripción: Temperaturas: decimales, límites y deduplicación.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// Misma fecha y llavero: O3 y temperatura tienen identidades independientes.
$temperatura = array_replace($medicion, ['tipo' => 'TEMPERATURA', 'unidad' => 'C',
    'valor' => 29.39, 'latitud' => 39.4, 'longitud' => -0.3]);
pedir('POST', '/mediciones', array_replace($temperatura, ['latitud' => null, 'longitud' => null]), $tokens['trabajador'], 422);
$guardadaTemp = pedir('POST', '/mediciones', $temperatura, $tokens['trabajador'], 201);
comprobar($guardadaTemp['data']['guardada'] && !$guardadaTemp['data']['duplicada'], 'Temperatura confirmada.');
$reintentoTemp = pedir('POST', '/mediciones', $temperatura, $tokens['trabajador'], 200);
comprobar($reintentoTemp['data']['duplicada'], 'Temperatura idempotente.');
pedir('POST', '/mediciones', array_replace($temperatura, ['valor' => 29.38]), $tokens['trabajador'], 409);
$filaTemp = sql("SELECT * FROM MEDICIONES WHERE id_llavero=? AND tipo='TEMPERATURA'", ["LL-$sufijo"])->fetch();
comprobar((float)$filaTemp['valor'] === 29.39 && (float)$filaTemp['latitud'] === 39.4 && (float)$filaTemp['longitud'] === -0.3, 'Grados y coordenadas conservados.');
pedir('POST', '/mediciones', array_replace($temperatura, ['latitud' => 0, 'longitud' => 0]), $tokens['trabajador'], 409);
foreach ([-40, -5.25, 0, 50] as $indice => $valor) {
    $negativa = array_replace($temperatura, ['valor' => $valor,
        'fecha_hora' => sprintf('2026-01-02T11:00:%02d.000Z', $indice)]);
    pedir('POST', '/mediciones', $negativa, $tokens['trabajador'], 201);
    pedir('POST', '/mediciones', $negativa, $tokens['trabajador'], 200);
}
try {
    sql("UPDATE MEDICIONES SET valor=50.01 WHERE id_llavero=? AND tipo='TEMPERATURA'", ["LL-$sufijo"]);
    throw new RuntimeException('La base aceptó una temperatura fuera de rango.');
} catch (PDOException $error) {
    comprobar(in_array($error->errorInfo[1] ?? 0, [3819, 4025], true), 'CHECK protege el rango de temperatura.');
}
pedir('POST', '/mediciones', $temperatura, $tokens['otro'], 403);
pedir('POST', '/mediciones', $temperatura, $tokens['jefe'], 403);
sql("DELETE FROM MEDICIONES WHERE id_llavero=? AND tipo='TEMPERATURA'", ["LL-$sufijo"]);
