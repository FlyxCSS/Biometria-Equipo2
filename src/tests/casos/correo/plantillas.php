<?php
/*
 * Nombre: plantillas.php
 * Descripción: Comprueba recuperación, bienvenida, soporte, escape HTML y alternativas MIME.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

$base = 'https://example.org/senda';
$enlace = $base . '/acceso#token=' . str_repeat('a', 64);
$html = plantillaCorreoHtml('SENDA: establece tu contraseña', "Recuperación\n\n$enlace", $base);
comprobar(str_contains($html, 'href="' . $enlace . '"') && str_contains($html, '30 minutos'), 'Recuperación sin enlace o caducidad');
$html = plantillaCorreoHtml('SENDA: crea tu contraseña', "Cuenta nueva. Caduca en 72 horas y solo puede usarse una vez.\n\n$enlace", $base);
comprobar(str_contains($html, 'Crea tu contraseña') && str_contains($html, '72 horas') && !str_contains($html, '30 minutos'), 'Alta sin plazo de 72 horas');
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

// Pago y aviso de suscripción: nada de contraseñas, botón al panel de suscripción.
$panel = $base . '/panel/organizacion/suscripcion';
$pagoTexto = "Hemos recibido el pago de la suscripción anual de Parque <Norte>.\n\nConcepto: Suscripción anual SENDA · pack Piloto (10 llaveros)\nImporte: 1.802,90 € (IVA incluido)\nTarjeta: ···· 4242\nReferencia: PAY-1\nPeriodo: del 11/12/2026 al 10/12/2027\n\nPuedes descargar la factura y el recibo desde el panel:\n$panel\n\nPago realizado en la pasarela simulada del proyecto: no se ha cobrado dinero real.";
foreach ([['SENDA: pago recibido · factura F-2026-0001', $pagoTexto, 'Pago recibido', 'Ver factura y recibo'],
          ['SENDA: tu suscripción vence mañana', "La suscripción vence el 12/12/2026 (mañana).\n\nPuedes renovarla y descargar la factura desde el panel:\n$panel", 'Tu suscripción vence mañana', 'Renovar la suscripción']] as [$asunto, $texto, $titulo, $boton]) {
    $html = plantillaCorreoHtml($asunto, $texto, $base);
    comprobar(str_contains($html, $titulo) && str_contains($html, '>' . $boton . '</a>') && str_contains($html, 'href="' . $panel . '"'), "Correo de suscripción sin título o botón: $asunto");
    comprobar(!preg_match('/contraseña|30 minutos|Acceso a SENDA/iu', $html), "Correo de suscripción confundido con recuperación: $asunto");
}
comprobar(str_contains(plantillaCorreoHtml('SENDA: pago recibido · factura F-1', $pagoTexto, $base), 'Parque &lt;Norte&gt;'), 'Escape en el correo de pago');
