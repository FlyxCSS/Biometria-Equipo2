<?php
/*
 * Nombre: recuperacion-tokens.php
 * Descripción: Recuperación: enlace de un uso, caducidad y cuenta desactivada.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// Preparación propia: no depende de que pase la comparación de respuesta genérica.
$respuestaActiva = pedir('POST', '/recuperaciones', ['correo' => $cuentas['trabajador']['correo']], '', 202);
$token = tokenDelCorreo($cuentas['trabajador']['correo']);
$nueva = 'Roble!Nube57Verde';
pedir('POST', '/recuperaciones/confirmacion', ['token' => $token, 'contrasena_nueva' => $nueva], '', 200);
pedir('GET', '/sesiones/actual', null, $tokens['trabajador'], 401);
pedir('POST', '/sesiones', ['correo' => $cuentas['trabajador']['correo'], 'contrasena' => $password], '', 401);
pedir('POST', '/sesiones', ['correo' => $cuentas['trabajador']['correo'], 'contrasena' => $nueva], '', 200);
pedir('POST', '/recuperaciones/confirmacion', ['token' => $token, 'contrasena_nueva' => $nueva], '', 422);

pedir('POST', '/recuperaciones', ['correo' => $correoAlta], '', 202);
$caducado = tokenDelCorreo($correoAlta);
sql('UPDATE TOKENS_ACCESO SET expira_en = UTC_TIMESTAMP() - INTERVAL 1 SECOND WHERE token_hash = ?', [hash('sha256', $caducado)]);
pedir('POST', '/recuperaciones/confirmacion', ['token' => $caducado, 'contrasena_nueva' => $nueva], '', 422);

pedir('POST', '/recuperaciones', ['correo' => $cuentas['otro']['correo']], '', 202);
$desactivado = tokenDelCorreo($cuentas['otro']['correo']);
sql('UPDATE USUARIOS SET activo = 0 WHERE id_usuario = ?', [$cuentas['otro']['id']]);
pedir('POST', '/recuperaciones/confirmacion', ['token' => $desactivado, 'contrasena_nueva' => $nueva], '', 422);
pedir('GET', '/sesiones/actual', null, $tokens['otro'], 401);
pedir('POST', '/sesiones', ['correo' => $cuentas['otro']['correo'], 'contrasena' => $password], '', 403);
$tokensAntes = (int)sql('SELECT COUNT(*) FROM TOKENS_ACCESO')->fetchColumn();
$correosAntes = (int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES')->fetchColumn();
$respuestaInactiva = pedir('POST', '/recuperaciones', ['correo' => $cuentas['otro']['correo']], '', 202);
comprobar($respuestaInactiva['data'] === $respuestaActiva['data'], 'Una cuenta desactivada recibe la misma respuesta genérica.');
comprobar((int)sql('SELECT COUNT(*) FROM TOKENS_ACCESO')->fetchColumn() === $tokensAntes, 'Una cuenta desactivada no obtiene otro token.');
comprobar((int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES')->fetchColumn() === $correosAntes, 'Una cuenta desactivada no genera otro correo.');
comprobar((int)sql('SELECT activo FROM USUARIOS WHERE id_usuario = ?', [$cuentas['otro']['id']])->fetchColumn() === 0, 'Recuperar no reactiva cuentas.');
