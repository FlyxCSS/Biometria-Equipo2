<?php
/*
 * Nombre: index.php
 * Descripción: Presentación pública OZORA y panel del parque.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Presentación pública OZORA y panel del parque.
 */


declare(strict_types=1);
require_once dirname(__DIR__) . '/business_logic/Apoyo.php';
require_once dirname(__DIR__) . '/communication/ContextoWeb.php';
ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; connect-src 'self'; img-src 'self' https://tile.openstreetmap.org; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
$base = rutaBaseAplicacion();
$ruta = rutaPeticionAplicacion();
if ($ruta !== null && str_starts_with($ruta, '/api/')) {
    require_once dirname(__DIR__) . '/communication/ServidorRest.php';
    atenderApi();
}
// Lista explícita: nunca entregar configuración, SQL, herramientas o código PHP.
$archivos = ['/js/LogicaFake.js' => ['LogicaFake.js', 'text/javascript'], '/' => ['index.html', 'text/html'], '/index.html' => ['index.html', 'text/html'],
    '/index.php' => ['index.html', 'text/html'], '/acceso' => ['acceso.html', 'text/html'],
    '/acceso/' => ['acceso.html', 'text/html'], '/js/app.js' => ['js/app.js', 'text/javascript'],
    '/js/publica.js' => ['js/publica.js', 'text/javascript'], '/css/publica.css' => ['css/publica.css', 'text/css'],
    '/map/leaflet.js' => ['vendor/leaflet/leaflet.js', 'text/javascript'],
    '/map/leaflet.css' => ['vendor/leaflet/leaflet.css', 'text/css'],
    '/css/estilos.css' => ['css/estilos.css', 'text/css']];
// El nombre debe ser un archivo simple existente, sin segmentos de directorio del solicitante.
if ($ruta !== null && preg_match('~^/assets/([a-z0-9-]+\.(svg|png|jpg))$~D', $ruta, $recurso)) {
    $archivo = 'assets/' . $recurso[1];
    $tiposImagen = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg'];
    if (is_file(__DIR__ . '/' . $archivo)) $archivos[$ruta] = [$archivo, $tiposImagen[$recurso[2]]];
}
if ($ruta !== null && preg_match('~^/assets/fonts/(sora|manrope)\.ttf$~D', $ruta, $fuente)) {
    $archivos[$ruta] = ['assets/fonts/' . $fuente[1] . '.ttf', 'font/ttf'];
}
if ($ruta === null || !isset($archivos[$ruta])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Página no encontrada.';
    exit;
}
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}
header('Cache-Control: no-store');
header('Content-Type: ' . $archivos[$ruta][1] . '; charset=UTF-8');
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    $archivo = $ruta === '/js/LogicaFake.js'
        ? dirname(__DIR__) . '/frontend_business_logic/LogicaFake.js'
        : __DIR__ . '/' . $archivos[$ruta][0];
    $tipo = $archivos[$ruta][1];
    if ($tipo === 'text/html') {
        $html = file_get_contents($archivo);
        $html = str_replace('<html lang="es">', '<html lang="es" data-base-path="' . htmlspecialchars($base, ENT_QUOTES, 'UTF-8') . '">', $html);
        echo str_replace(['href="/', 'src="/'], ['href="' . $base . '/', 'src="' . $base . '/'], $html);
    } elseif ($tipo === 'text/css') {
        echo str_replace("url('/", "url('" . $base . '/', file_get_contents($archivo));
    } else {
        readfile($archivo);
    }
}
