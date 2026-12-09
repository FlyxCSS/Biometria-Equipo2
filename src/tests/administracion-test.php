<?php
/*
 * Nombre: administracion-test.php
 * Descripción: Administración SENDA. Cada escenario conserva su diagnóstico y no oculta fallos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require __DIR__ . '/apoyo/Pruebas.php';
require __DIR__ . '/apoyo/Mysql.php';
$suite = new Pruebas('Administración SENDA');
$contexto = [];
$suite->caso('Preparación: MySQL local y correo aislado', function () use (&$contexto): void {
    $contexto = entornoMysql();
});
if (!isset($contexto['db'])) $suite->terminar();
$suite->caso('Organizaciones y llaveros: reglas, límites y restricciones del esquema', function () use (&$contexto): void {
    ejecutarCaso(__DIR__ . '/casos/admin/organizaciones-llaveros.php', $contexto);
});
if (in_array('--http', $argv, true)) {
    $suite->caso('Administración: contrato REST autenticado', function () use (&$contexto): void {
        requerirDatos(['alta', 'll'], $contexto);
        ejecutarCaso(__DIR__ . '/casos/admin/contrato-rest.php', $contexto);
    });
}
$suite->terminar();
