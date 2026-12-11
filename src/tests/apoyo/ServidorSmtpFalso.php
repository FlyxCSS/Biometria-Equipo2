<?php
/*
 * Nombre: ServidorSmtpFalso.php
 * Descripción: Servidor SMTP de pruebas en 127.0.0.1 que atiende una conexión y guarda lo recibido.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Prueba el cliente SMTP sin red externa ni envíos reales.
 * Uso: php ServidorSmtpFalso.php <modo: ok|auth|rcpt> <archivo de registro>
 */

declare(strict_types=1);

[$modo, $registro] = [$argv[1] ?? 'ok', $argv[2] ?? ''];
$servidor = stream_socket_server('tcp://127.0.0.1:0', $codigo, $texto);
if ($servidor === false) { fwrite(STDERR, $texto); exit(1); }
echo explode(':', stream_socket_get_name($servidor, false))[1], "\n";
fflush(STDOUT);
$cliente = stream_socket_accept($servidor, 10);
if ($cliente === false) exit(1);
$recibido = '';
$responder = static fn(string $linea) => fwrite($cliente, $linea . "\r\n");
$responder('220 falso ESMTP');
$paso = '';
$rcpt = 0;
while (($linea = fgets($cliente)) !== false) {
    $recibido .= $linea;
    $orden = strtoupper(rtrim($linea, "\r\n"));
    if ($paso === 'datos') {
        if (rtrim($linea, "\r\n") === '.') { $paso = ''; $responder('250 2.0.0 OK aceptado'); }
        continue;
    }
    if ($paso === 'usuario') { $paso = 'clave'; $responder('334 UGFzc3dvcmQ6'); continue; }
    if ($paso === 'clave') {
        $paso = '';
        $responder($modo === 'auth' ? '535-5.7.8 Username and Password not accepted.' : '235 2.7.0 Accepted');
        if ($modo === 'auth') $responder('535 5.7.8 BadCredentials');
        continue;
    }
    if (str_starts_with($orden, 'EHLO')) { $responder('250-falso'); $responder('250 AUTH LOGIN PLAIN'); }
    elseif ($orden === 'AUTH LOGIN') { $paso = 'usuario'; $responder('334 VXNlcm5hbWU6'); }
    elseif (str_starts_with($orden, 'MAIL FROM')) $responder('250 OK');
    elseif (str_starts_with($orden, 'RCPT TO')) {
        $rcpt++;
        $responder($modo === 'rcpt' && $rcpt === 1 ? '550 5.1.1 Usuario desconocido' : '250 OK');
    }
    elseif ($orden === 'DATA') { $paso = 'datos'; $responder('354 Adelante'); }
    elseif ($orden === 'RSET') $responder('250 OK');
    elseif ($orden === 'QUIT') { $responder('221 Adiós'); break; }
    else $responder('500 Orden desconocida');
}
file_put_contents($registro, $recibido);
