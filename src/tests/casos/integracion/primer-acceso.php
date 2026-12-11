<?php
/*
 * Nombre: primer-acceso.php
 * Descripción: Primer acceso: cambiar contraseña y revocar sesiones.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// La cuenta nueva activa su contraseña mediante el enlace, sin una clave impuesta por su jefe.
pedir('POST','/sesiones',['correo'=>$correoAlta,'contrasena'=>$password],'',401);
$enlaceAlta=tokenDelCorreo($correoAlta);
$activada=pedir('POST','/recuperaciones/confirmacion',['token'=>$enlaceAlta,'contrasena_nueva'=>$password],'',200);
comprobar($activada['data']['rol']==='trabajador','El enlace identifica el destino de acceso móvil.');
comprobar((int)sql('SELECT debe_cambiar_contrasena FROM USUARIOS WHERE email=?',[$correoAlta])->fetchColumn()===0,'La contraseña del enlace ya es definitiva.');
pedir('POST','/recuperaciones/confirmacion',['token'=>$enlaceAlta,'contrasena_nueva'=>$password],'',422);
// Fixture legado: conservamos además la prueba del cambio obligatorio de cuentas antiguas.
sql('UPDATE USUARIOS SET debe_cambiar_contrasena=1 WHERE email=?',[$correoAlta]);
$primerLogin = pedir('POST', '/sesiones', ['correo' => $correoAlta, 'contrasena' => $password], '', 200);
comprobar($primerLogin['data']['usuario']['debe_cambiar_contrasena'] === true, 'Android recibe el indicador de primer acceso.');
$tokenInicial = $primerLogin['data']['token'];
$otraSesionInicial = pedir('POST', '/sesiones', ['correo' => $correoAlta, 'contrasena' => $password], '', 200);
pedir('GET', '/sesiones/actual', null, $tokenInicial, 200);
$bloqueada = pedir('POST', '/mediciones', $medicion, $tokenInicial, 403);
comprobar($bloqueada['error']['codigo'] === 'CAMBIO_CONTRASENA_REQUERIDO', 'No puede operar antes de cambiar la contraseña.');
$cambio = ['contrasena_actual' => $password, 'contrasena_nueva' => 'NuevaCuentaPersonal-2026'];
pedir('POST', '/usuarios/actual/contrasena', $cambio, '', 401);
$cambioInvalido = $cambio;
$cambioInvalido['contrasena_actual'] = 'incorrecta';
pedir('POST', '/usuarios/actual/contrasena', $cambioInvalido, $tokenInicial, 403);
$cambioInvalido['contrasena_actual'] = $password;
$cambioInvalido['contrasena_nueva'] = $password;
pedir('POST', '/usuarios/actual/contrasena', $cambioInvalido, $tokenInicial, 422);
$cambioInvalido = $cambio;
$cambioInvalido['id_usuario'] = $cuentas['jefe']['id'];
pedir('POST', '/usuarios/actual/contrasena', $cambioInvalido, $tokenInicial, 422);
pedir('POST', '/usuarios/actual/contrasena', $cambio, $tokenInicial, 200);
pedir('GET', '/sesiones/actual', null, $tokenInicial, 401);
pedir('GET', '/sesiones/actual', null, $otraSesionInicial['data']['token'], 401);
pedir('POST', '/sesiones', ['correo' => $correoAlta, 'contrasena' => $password], '', 401);
$loginNuevo = pedir('POST', '/sesiones', ['correo' => $correoAlta, 'contrasena' => $cambio['contrasena_nueva']], '', 200);
comprobar($loginNuevo['data']['usuario']['debe_cambiar_contrasena'] === false, 'La nueva contraseña elimina la obligación de cambio.');
comprobar((int)sql('SELECT debe_cambiar_contrasena FROM USUARIOS WHERE email = ?', [$correoAlta])->fetchColumn() === 0, 'Estado guardado en MySQL.');
