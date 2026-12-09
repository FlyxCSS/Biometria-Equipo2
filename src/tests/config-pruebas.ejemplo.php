<?php
/*
 * Nombre: config-pruebas.ejemplo.php
 * Descripción: Plantilla exclusivamente local para pruebas MySQL y buzón de correo a archivos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// Copiar a .local/config-pruebas.php y adaptar la cuenta creada en MySQL.
// Esta plantilla no contiene credenciales de producción.
return [
    'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=senda_test;charset=utf8mb4',
    'db_user' => 'senda_test',
    'db_password' => 'CAMBIAR_SOLO_EN_LA_COPIA_LOCAL',
    'app_url' => 'http://127.0.0.1:8081',
    'environment' => 'local',
    'mail_transport' => 'file',
    'mail_from' => 'pruebas@example.org',
    'mail_directory' => __DIR__ . '/correo-pruebas',
    'session_hours' => 24,
];
