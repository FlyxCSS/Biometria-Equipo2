<?php
/*
 * Nombre: validaciones-test.php
 * Descripción: Validaciones del contrato. Ejecuta casos cortos y devuelve el resumen de aceptación.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

require __DIR__ . '/apoyo/Pruebas.php';
require __DIR__ . '/apoyo/Validacion.php';
$suite = new Pruebas('Validaciones del contrato');
$contexto = [];
$suite->caso('Ozono, GPS, fechas UTC y correo', function () use (&$contexto): void { ejecutarCaso(__DIR__ . '/casos/validacion/ozono.php', $contexto); });
$suite->caso('Temperatura, precisión y límites', function () use (&$contexto): void { ejecutarCaso(__DIR__ . '/casos/validacion/temperatura.php', $contexto); });
$suite->terminar();
