<?php
/*
 * Nombre: organizacion-test.php
 * Descripción: Gestión de organización. Cada escenario conserva su diagnóstico y no oculta fallos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require __DIR__ . '/apoyo/Pruebas.php';
require __DIR__ . '/apoyo/Mysql.php';
$suite = new Pruebas('Gestión de organización');
$contexto = [];
$suite->caso('Preparación: MySQL local y correo aislado', function () use (&$contexto): void {
    $contexto = entornoMysql();
});
if (!isset($contexto['db'])) $suite->terminar();
$suite->caso('Preparar organizaciones independientes', function () use (&$contexto): void {
    ejecutarCaso(__DIR__ . '/casos/organizacion/datos.php', $contexto);
});
$suite->caso('Parques: crear, editar, eliminar y aislar', function () use (&$contexto): void {
    requerirDatos(['primera'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/organizacion/parques.php', $contexto);
});
$suite->caso('Cupos: límite contratado y llaveros existentes', function () use (&$contexto): void {
    requerirDatos(['parque', 'otro'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/organizacion/cupos.php', $contexto);
});
$suite->caso('Jefes de parque: alta, acceso, permisos y baja', function () use (&$contexto): void {
    requerirDatos(['parque', 'ajeno'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/organizacion/jefes.php', $contexto);
});
$suite->caso('Suscripciones: pago simulado, facturas y avisos', function () use (&$contexto): void {
    requerirDatos(['primera', 'segunda'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/organizacion/suscripciones.php', $contexto);
});
$suite->terminar();
