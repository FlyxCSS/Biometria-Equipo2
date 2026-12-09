<?php
/*
 * Nombre: recorrido-integracion-test.php
 * Descripción: Recorrido de lecturas: API y MySQL reales. Cada escenario conserva su diagnóstico y no oculta fallos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require __DIR__ . '/apoyo/Pruebas.php';
require __DIR__ . '/apoyo/Mysql.php';
$suite = new Pruebas('Recorrido de lecturas: API y MySQL reales');
$contexto = [];
$suite->caso('Preparación: MySQL local y correo aislado', function () use (&$contexto): void {
    $contexto = entornoMysql();
});
if (!isset($contexto['db'])) $suite->terminar();
$servidorListo = false;
$suite->caso('Servidor REST disponible', function () use (&$servidorListo): void {
    pedir('GET', '/sesiones/actual', null, '', 401);
    $servidorListo = true;
});
if (!$servidorListo) $suite->terminar();
$suite->caso('Datos ficticios: organizaciones, parques, trabajadores y llaveros', function () use (&$contexto): void {
    ejecutarCaso(__DIR__ . '/apoyo/DatosMysql.php', $contexto);
});
$suite->caso('Sesiones: contraseña errónea, token protegido y permisos', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/sesiones.php', $contexto);
});
$suite->caso('Lecturas de ozono: validación, guardado y reintentos', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/ozono.php', $contexto);
});
$suite->caso('Temperaturas: decimales, límites y deduplicación', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens', 'medicion'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/temperatura.php', $contexto);
});
$suite->caso('Orden de captura y conservación del histórico al reasignar', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens', 'medicion'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/orden-historico.php', $contexto);
});
$suite->caso('Recorridos: sincronización HTTP y acceso exclusivo al parque', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/paneles/rutas-http.php', $contexto);
});
$suite->caso('Alta de trabajadores: validación, duplicados y catálogo de roles', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/alta-trabajador.php', $contexto);
});
$suite->caso('Alta por enlace y compatibilidad: cambiar contraseña y revocar sesiones', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens', 'medicion', 'correoAlta'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/primer-acceso.php', $contexto);
});
$suite->caso('Recuperación: misma respuesta para correo registrado e inexistente', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/recuperacion.php', $contexto);
});
$suite->caso('Recuperación: enlace de un uso, caducidad y cuenta desactivada', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens', 'correoAlta'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/recuperacion-tokens.php', $contexto);
});
$suite->caso('Cierre, caducidad y organización desactivada', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques', 'tokens'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/revocacion.php', $contexto);
});
$suite->caso('Rutas privadas: fuentes y configuración inaccesibles', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/rutas-privadas.php', $contexto);
});
$suite->caso('Límite de intentos por cuenta', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/limites.php', $contexto);
});
$suite->caso('Formulario de contacto: validación y persistencia', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/contacto.php', $contexto);
});
$suite->caso('Páginas y recursos públicos', function () use (&$contexto): void {
    requerirDatos(['cuentas', 'parques'], $contexto);
    ejecutarCaso(__DIR__ . '/casos/integracion/recursos.php', $contexto);
});
$suite->terminar();
