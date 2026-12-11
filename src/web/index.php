<?php
/*
 * Nombre: index.php
 * Descripción: Entrada y rutas de la web: portada pública, acceso, paneles por perfil y API REST.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026 (rutas por carpetas: 04/12/2026)
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Sirve solo archivos permitidos de publica/, acceso/, panel/, vendor/ y assets/; la API pasa a ServidorRest.php.
 */


declare(strict_types=1);
require_once dirname(__DIR__) . '/business_logic/Apoyo.php';
require_once dirname(__DIR__) . '/communication/ContextoWeb.php';
ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; connect-src 'self'; img-src 'self' data: https://tile.openstreetmap.org https://server.arcgisonline.com; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
$base = rutaBaseAplicacion();
$ruta = rutaPeticionAplicacion();
if ($ruta !== null && str_starts_with($ruta, '/api/')) {
    require_once dirname(__DIR__) . '/communication/ServidorRest.php';
    atenderApi();
}
// Páginas: direcciones limpias → archivo HTML. Se mantiene /acceso para los enlaces de los correos.
$paginas = [
    '/' => 'publica/index.html', '/index.html' => 'publica/index.html', '/index.php' => 'publica/index.html',
    '/producto' => 'publica/producto.html', '/contacto' => 'publica/contacto.html', '/mapa' => 'publica/mapa.html',
    '/acceso' => 'acceso/iniciar-sesion.html', '/acceso/' => 'acceso/iniciar-sesion.html',
    '/acceso/recuperar-contrasena' => 'acceso/recuperar-contrasena.html',
    '/acceso/cambiar-contrasena-inicial' => 'acceso/cambiar-contrasena-inicial.html',
    '/panel/admin' => 'panel/admin/inicio.html',
];
$vistaOrganizacion = [
    '/panel/organizacion' => 'inicio', '/panel/organizacion/parques' => 'parques',
    '/panel/organizacion/llaveros' => 'llaveros', '/panel/organizacion/jefes-parque' => 'jefes-parque',
    '/panel/organizacion/mediciones' => 'mediciones', '/panel/organizacion/estadisticas' => 'mediciones',
    '/panel/organizacion/soporte' => 'soporte', '/panel/organizacion/consultas'=>'soporte', '/panel/organizacion/guardabosques'=>'guardabosques', '/panel/organizacion/suscripcion'=>'suscripcion',
][$ruta] ?? null;
if ($vistaOrganizacion !== null) $paginas[$ruta] = 'panel/organizacion/panel.php';
$vistasParque = [
    '/panel/jefe-parque' => 'inicio',
    '/panel/jefe-parque/mapa' => 'mapa', '/panel/jefe-parque/estadisticas'=>'mapa', '/panel/jefe-parque/rutas'=>'rutas',
    '/panel/jefe-parque/historial' => 'rutas',
    '/panel/jefe-parque/trabajadores' => 'trabajadores',
    '/panel/jefe-parque/llaveros' => 'llaveros',
    '/panel/jefe-parque/llaveros/actividad' => 'actividad',
    '/panel/jefe-parque/soporte' => 'soporte',
];
$vistaParque = $vistasParque[$ruta] ?? null;
if ($vistaParque !== null) $paginas[$ruta] = 'panel/jefe-parque/panel.php';
$vistasAdmin = ['/panel/admin' => 'inicio', '/panel/admin/organizaciones' => 'organizaciones',
    '/panel/admin/llaveros' => 'llaveros', '/panel/admin/soporte' => 'soporte', '/panel/admin/consultas'=>'soporte', '/panel/admin/suscripciones'=>'suscripciones'];
$vistaAdmin = $vistasAdmin[$ruta] ?? null;
if ($vistaAdmin !== null) $paginas[$ruta] = 'panel/admin/panel.php';
$archivos = ['/js/LogicaFake.js' => ['LogicaFake.js', 'text/javascript']];
foreach ($paginas as $direccion => $pagina) $archivos[$direccion] = [$pagina, 'text/html'];
// Hojas de estilo y scripts de la web: solo .js/.css dentro de publica/, acceso/, panel/ y vendor/, con nombres
// de letras, números y guiones (sin «..», puntos ni otros caracteres). Nunca se entrega PHP, SQL ni configuración.
if ($ruta !== null && preg_match('~^/((?:publica|acceso|panel|vendor)(?:/[a-z0-9-]+)*/[a-z0-9-]+\.(js|css))$~D', $ruta, $recurso)
    && is_file(__DIR__ . '/' . $recurso[1])) {
    $archivos[$ruta] = [$recurso[1], $recurso[2] === 'js' ? 'text/javascript' : 'text/css'];
}
// El nombre debe ser un archivo simple existente, sin segmentos de directorio del solicitante.
if ($ruta !== null && preg_match('~^/assets/([a-z0-9-]+\.(svg|png|jpg|ico|glb))$~D', $ruta, $recurso)) {
    $archivo = 'assets/' . $recurso[1];
    $tiposImagen = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'ico' => 'image/x-icon',
        'glb' => 'model/gltf-binary'];
    if (is_file(__DIR__ . '/' . $archivo)) $archivos[$ruta] = [$archivo, $tiposImagen[$recurso[2]]];
}
// Los navegadores piden /favicon.ico por su cuenta: se entrega el de OZORA.
if ($ruta === '/favicon.ico') $archivos[$ruta] = ['assets/favicon-ozora.ico', 'image/x-icon'];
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
        if ($vistaParque !== null || $vistaAdmin !== null || $vistaOrganizacion !== null) {
            ob_start();
            require $archivo;
            $html = ob_get_clean();
        } else {
            $html = file_get_contents($archivo);
        }
        $html = str_replace('<html lang="es">', '<html lang="es" data-base-path="' . htmlspecialchars($base, ENT_QUOTES, 'UTF-8') . '">', $html);
        echo str_replace(['href="/', 'src="/'], ['href="' . $base . '/', 'src="' . $base . '/'], $html);
    } elseif ($tipo === 'text/css') {
        echo str_replace("url('/", "url('" . $base . '/', file_get_contents($archivo));
    } else {
        readfile($archivo);
    }
}
