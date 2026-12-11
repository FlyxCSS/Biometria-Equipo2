<?php
/*
 * Nombre: example.php
 * Descripción: Plantilla privada de configuración del entorno.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Plantilla privada de configuración del entorno.
 */


return [
    'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=senda;charset=utf8mb4',
    'db_user' => 'senda',
    'db_password' => 'CAMBIAR_EN_LOCAL',
    'app_url' => 'http://127.0.0.1:8080',
    'environment' => 'local', // En producción exigir HTTPS y usar transporte smtp (o mail).
    // file: buzón local privado; smtp: directo al servidor SMTP (Gmail); mail: mail() de PHP y correo del servidor.
    'mail_transport' => 'smtp',
    'mail_from' => 'cuenta@gmail.com', // Con Gmail, la misma cuenta que smtp_user.
    // Solo con mail_transport=smtp. En Gmail: verificación en dos pasos + contraseña de aplicación (16 letras, sin espacios).
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587, // 587 con STARTTLS; 465 con TLS directo.
    'smtp_user' => 'cuenta@gmail.com',
    'smtp_password' => 'CAMBIAR_EN_LOCAL', // Nunca en Git.
    'mail_directory' => dirname(__DIR__, 2) . '/var/mail',
    'session_hours' => 24,
    // Asistente ambiental (opcional). Sin clave o sin `composer install` en src/, el chat funciona en modo demostración.
    'asistente_api_key' => '', // Clave de la API de Claude (Anthropic). Nunca en Git.
    // Solo para pruebas locales sin OpenSSL: bases HTTP alternativas de Open-Meteo.
    // 'open_meteo_aire' => 'http://127.0.0.1:8791/aire',
    // 'open_meteo_tiempo' => 'http://127.0.0.1:8791/tiempo',
];
