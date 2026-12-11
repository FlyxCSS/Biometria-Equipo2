<?php
/*
 * Nombre: rutas-privadas.php
 * Descripción: Rutas privadas: fuentes y configuración inaccesibles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// El servidor no publica ni fuentes ni herramientas, aunque se conozca su ruta.
foreach (['/config/local.php', '/src/config/local.php', '/.local/config-test.php', '/src/database/database.sql', '/tools/gestionar.php', '/src/tools/gestionar.php', '/.git/config'] as $privada) {
    $texto = file_get_contents($base . $privada, false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 10]]));
    comprobar(str_contains($http_response_header[0] ?? '', '404'), "Recurso privado inaccesible: $privada");
    comprobar($texto === 'Página no encontrada.', 'El rechazo no entrega contenido privado.');
}
