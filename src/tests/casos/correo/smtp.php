<?php
/*
 * Nombre: smtp.php
 * Descripción: Comprueba el cliente SMTP contra un servidor falso local: envío, rechazo de contraseña y de destinatario.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

$probarSmtp = static function (string $modo, callable $uso): string {
    $registro = tempnam(sys_get_temp_dir(), 'smtp');
    $proceso = proc_open([PHP_BINARY, dirname(__DIR__, 2) . '/apoyo/ServidorSmtpFalso.php', $modo, $registro],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $canales);
    if (!is_resource($proceso)) throw new RuntimeException('No se pudo iniciar el servidor SMTP falso.');
    $puerto = (int)trim((string)fgets($canales[1]));
    comprobar($puerto > 0, 'El servidor SMTP falso no indicó su puerto');
    $cliente = new ClienteSmtp([
        'smtp_host' => '127.0.0.1', 'smtp_port' => $puerto, 'smtp_secure' => 'none', 'environment' => 'local',
        'smtp_user' => 'cuenta@example.org', 'smtp_password' => 'clave-secreta-de-prueba',
        'mail_from' => 'cuenta@example.org', 'app_url' => 'http://127.0.0.1:8080', 'smtp_timeout' => 5,
    ]);
    try { $uso($cliente); } finally { $cliente->cerrar(); }
    foreach ($canales as $canal) fclose($canal);
    proc_close($proceso);
    $texto = (string)file_get_contents($registro);
    unlink($registro);
    return $texto;
};
$mensaje = componerCorreo(['asunto' => 'SENDA: establece tu contraseña', 'cuerpo' => "Hola\n\nhttps://example.org/acceso"], ['app_url' => 'https://example.org']);
$mensaje['cuerpo'] .= ".linea que empieza por punto\r\n";

$recibido = $probarSmtp('ok', fn(ClienteSmtp $c) => $c->enviar('destino@example.org', $mensaje));
comprobar(str_contains($recibido, 'STARTTLS') === false && str_contains($recibido, 'AUTH LOGIN'), 'No se autenticó');
comprobar(str_contains($recibido, 'MAIL FROM:<cuenta@example.org>') && str_contains($recibido, 'RCPT TO:<destino@example.org>'), 'Sobre SMTP incorrecto');
comprobar(str_contains($recibido, "To: <destino@example.org>\r\n") && str_contains($recibido, 'Subject: =?UTF-8?B?'), 'Faltan cabeceras');
comprobar(str_contains($recibido, "\r\n..linea que empieza por punto\r\n"), 'No se escapó el punto inicial');

$error = '';
$probarSmtp('auth', function (ClienteSmtp $c) use ($mensaje, &$error): void {
    try { $c->enviar('destino@example.org', $mensaje); } catch (ErrorSmtp $e) { $error = $e->getMessage(); }
    comprobar(!$c->conectado(), 'Sigue conectado tras fallar la autenticación');
});
comprobar(str_contains($error, '535') && str_contains($error, 'BadCredentials'), 'El error no muestra la respuesta del servidor');
comprobar(!str_contains($error, 'clave-secreta') && !str_contains($error, base64_encode('clave-secreta-de-prueba')), 'El error expone la contraseña');

$error = '';
$recibido = $probarSmtp('rcpt', function (ClienteSmtp $c) use ($mensaje, &$error): void {
    try { $c->enviar('nadie@example.org', $mensaje); } catch (ErrorSmtp $e) { $error = $e->getMessage(); }
    comprobar($c->conectado(), 'Un destinatario rechazado no debe cerrar la sesión');
    $c->enviar('destino@example.org', $mensaje);
});
comprobar(str_contains($error, '550 5.1.1'), 'No se informó del destinatario rechazado');
comprobar(substr_count($recibido, 'AUTH LOGIN') === 1 && str_contains($recibido, 'RSET'), 'Debe reutilizar la sesión tras un rechazo');
