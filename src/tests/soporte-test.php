<?php
/*
 * Nombre: soporte-test.php
 * Descripción: Consultas de soporte, permisos, conversación y correo transaccional.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require __DIR__ . '/apoyo/Pruebas.php';
require __DIR__ . '/apoyo/Mysql.php';
$suite = new Pruebas('Soporte técnico');
$contexto = [];
$suite->caso('Preparación: MySQL local y correo aislado', function () use (&$contexto): void {
    $contexto = entornoMysql();
});
if (!isset($contexto['db'])) $suite->terminar();
$suite->caso('Consultas: privacidad, respuestas, cierre y aviso al autor', function () use (&$contexto): void {
    ejecutarCaso(__DIR__ . '/casos/soporte/conversacion.php', $contexto);
});
$suite->terminar();
