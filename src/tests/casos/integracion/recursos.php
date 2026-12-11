<?php
/*
 * Nombre: recursos.php
 * Descripción: Páginas y recursos públicos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

foreach (['/' => 'OZORA · Conoce el aire', '/acceso' => 'SENDA · Acceso'] as $rutaPublica => $titulo) {
    $html = file_get_contents($base . $rutaPublica);
    comprobar(str_contains($html, $titulo), "Página disponible: $rutaPublica");
}
foreach (['/assets/ozora.svg', '/assets/senda.svg', '/assets/bosque.png', '/assets/fonts/sora.ttf', '/assets/fonts/manrope.ttf'] as $recursoPublico) {
    $bytes = file_get_contents($base . $recursoPublico);
    comprobar(strlen($bytes) > 100, "Recurso público no vacío: $recursoPublico");
}
