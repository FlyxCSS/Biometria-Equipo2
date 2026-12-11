<?php
/*
 * Nombre: correo-test.php
 * Descripción: Plantillas de correo. Ejecuta casos cortos y devuelve el resumen de aceptación.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

require __DIR__ . '/apoyo/Pruebas.php';

$suite = new Pruebas('Plantillas de correo');
$contexto = [];
$suite->caso('Recuperación, bienvenida y soporte: enlaces, escape y formato', function () use (&$contexto): void { ejecutarCaso(__DIR__ . '/casos/correo/plantillas.php', $contexto); });
$suite->caso('Cliente SMTP: envío, contraseña rechazada y destinatario rechazado', function () use (&$contexto): void { ejecutarCaso(__DIR__ . '/casos/correo/smtp.php', $contexto); });
$suite->terminar();
