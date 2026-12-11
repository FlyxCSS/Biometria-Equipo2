<?php
/*
 * Nombre: recuperacion.php
 * Descripción: Recuperación: misma respuesta para correo registrado e inexistente.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$recuperacion = pedir('POST', '/recuperaciones', ['correo' => $cuentas['trabajador']['correo']], '', 202);
$tokensAntes = (int)sql('SELECT COUNT(*) FROM TOKENS_ACCESO')->fetchColumn();
$correosAntes = (int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES')->fetchColumn();
foreach (["nadie-$sufijo@example.org", "nadie-$sufijo@example.invalid"] as $correoInexistente) {
    $inexistente = pedir('POST', '/recuperaciones', ['correo' => $correoInexistente], '', 202);
    comprobar($recuperacion['data'] === $inexistente['data'], 'Respuesta genérica para cuentas inexistentes, también sin dominio entregable.');
}
comprobar((int)sql('SELECT COUNT(*) FROM TOKENS_ACCESO')->fetchColumn() === $tokensAntes, 'Una cuenta inexistente no genera tokens.');
comprobar((int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES')->fetchColumn() === $correosAntes, 'Una cuenta inexistente no genera correos.');
pedir('POST', '/recuperaciones', ['correo' => 'correo-sin-formato'], '', 422);
