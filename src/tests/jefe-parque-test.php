<?php
/*
 * Nombre: jefe-parque-test.php
 * Descripción: Gestión del jefe de parque. Cada escenario conserva su diagnóstico y no oculta fallos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require __DIR__ . '/apoyo/Pruebas.php';
require __DIR__ . '/apoyo/Mysql.php';
$suite = new Pruebas('Gestión del jefe de parque');
$contexto = [];
$suite->caso('Preparación: MySQL local y correo aislado', function () use (&$contexto): void {
    $contexto = entornoMysql();
});
if (!isset($contexto['db'])) $suite->terminar();
$suite->caso('Trabajadores: activar, desactivar y rechazar accesos ajenos', function () use (&$contexto): void {
    ejecutarCaso(__DIR__ . '/casos/jefe/cuentas.php', $contexto);
});
$suite->caso('Inventario: asignar, liberar y aislar sensores entre parques', function () use (&$contexto): void {
    ejecutarCaso(__DIR__ . '/casos/jefe/inventario.php', $contexto);
});
$suite->terminar();
