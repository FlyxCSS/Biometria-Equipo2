<?php
/*
 * Nombre: logica-negocio-test.php
 * Descripción: Lógica de negocio sin servidor. Ejecuta casos cortos y devuelve el resumen de aceptación.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

require __DIR__ . '/apoyo/Pruebas.php';
require __DIR__ . '/apoyo/Sqlite.php';
$suite = new Pruebas('Lógica de negocio: llamadas directas');
$contexto = [];
$suite->caso('Fotos y vinculación: guardar, eliminar, asignar y liberar', function () use (&$contexto): void { ejecutarCaso(__DIR__ . '/casos/logica/perfil-llavero.php', $contexto); });
$suite->caso('Historial: paginación, cursores y aislamiento de cuenta', function () use (&$contexto): void { ejecutarCaso(__DIR__ . '/casos/logica/historial.php', $contexto); });
$suite->caso('Mapa: fechas, estadísticas y aislamiento por parque/organización', function () use (&$contexto): void { ejecutarCaso(__DIR__ . '/casos/logica/mapa.php', $contexto); });
if (in_array('--mysql', $argv, true)) {
    require __DIR__ . '/apoyo/Mysql.php';
    $suite->caso('Sesiones y mediciones: lógica directa sobre MySQL local', function (): void {
        $contextoMysql = entornoMysql();
        ejecutarCaso(__DIR__ . '/casos/logica/sesion-mediciones.php', $contextoMysql);
    });
}
$suite->terminar();
