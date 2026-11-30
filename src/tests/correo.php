<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/business_logic/Correo.php';

function comprobar(bool $ok, string $mensaje): void {
    if (!$ok) throw new RuntimeException($mensaje);
}
$base = 'https://example.org/senda';
$enlace = $base . '/acceso#token=' . str_repeat('a', 64);
$html = plantillaCorreoHtml('SENDA: establece tu contraseña', "Recuperación\n\n$enlace", $base);
comprobar(str_contains($html, 'href="' . $enlace . '"') && str_contains($html, '30 minutos'), 'Recuperación sin enlace o caducidad');
$html = plantillaCorreoHtml('Bienvenida', "Correo: prueba@example.org\nContraseña inicial: Clave<temporal>9!\n\n$base/acceso", $base);
comprobar(str_contains($html, 'Bienvenido a SENDA') && str_contains($html, 'Clave&lt;temporal&gt;9!'), 'Bienvenida o escape incorrectos');
foreach (['', "\n\n$base/acceso"] as $acceso) {
    $texto = "Respuesta <segura> con https://externo.example/ y Contraseña inicial: en el texto" . $acceso;
    $html = plantillaCorreoHtml('SENDA: respuesta a tu consulta', $texto, $base);
    comprobar(str_contains($html, 'Respuesta a tu consulta') && str_contains($html, '&lt;segura&gt;'), 'Respuesta o escape incorrectos');
    comprobar(!str_contains($html, '30 minutos') && !str_contains($html, 'Establecer contraseña'), 'Soporte confundido con recuperación');
    comprobar(!str_contains($html, 'href="https://externo.example/'), 'Enlace externo convertido en botón');
    comprobar(str_contains($html, 'href="' . $base . '/acceso"') === ($acceso !== ''), 'Botón de soporte incorrecto');
}
$mensaje = componerCorreo(['asunto' => 'Recuperación', 'cuerpo' => "Prueba\n\n$enlace"], ['app_url' => $base]);
comprobar(str_contains($mensaje['cuerpo'], 'text/plain') && str_contains($mensaje['cuerpo'], 'text/html'), 'Faltan alternativas MIME');
echo "Correo: recuperación, bienvenida, soporte, enlaces y escape HTML correctos. No se han enviado correos.\n";
