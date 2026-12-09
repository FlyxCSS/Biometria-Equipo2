<?php
/*
 * Nombre: jefes.php
 * Descripción: Alta, recuperación de acceso y desactivación de responsables del parque.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$alta = ['nombre' => 'Responsable', 'correo' => 'responsable-'.$sufijo.'@example.org', 'id_parque' => $parque];
$jefe = $logica->crearJefeParqueOrganizacion($primera, $alta)['id_usuario'];
rechaza('ALTA_NO_DISPONIBLE', fn() => $logica->crearJefeParqueOrganizacion($primera, $alta));
rechaza('DATOS_INVALIDOS', fn() => $logica->crearJefeParqueOrganizacion($primera, ['correo' => 'incorrecto'] + $alta));
rechaza('DATOS_INVALIDOS', fn() => $logica->crearJefeParqueOrganizacion($primera, ['nombre' => ''] + $alta));
rechaza('PARQUE_NO_DISPONIBLE', fn() => $logica->crearJefeParqueOrganizacion($primera, ['id_parque' => $ajeno] + $alta));
comprobar(count($logica->jefesParqueOrganizacion($primera)['jefes']) === 1);
comprobar($logica->jefesParqueOrganizacion($segunda)['jefes'] === []);
$correo = sql('SELECT cuerpo FROM CORREOS_PENDIENTES WHERE destinatario=? ORDER BY id_correo DESC LIMIT 1', [$alta['correo']])->fetchColumn();
comprobar(preg_match('/#token=([a-f0-9]{64})/', $correo, $partes) === 1);
$clave = 'Prueba!Verde84monte';
$logica->restablecerContrasena(['token' => $partes[1], 'contrasena_nueva' => $clave]);
$sesion = $logica->iniciarSesion(['correo' => $alta['correo'], 'contrasena' => $clave]);
$autenticado = $logica->autenticar($sesion['token']);
comprobar($autenticado['rol'] === 'jefe_parque' && (int)$autenticado['id_parque'] === $parque);
rechaza('PARQUE_NO_DISPONIBLE', fn() => $logica->ultimaMedicion($autenticado, $otro));
rechaza('CUENTA_NO_EXISTE', fn() => $logica->desactivarJefeParqueOrganizacion($segunda, ['id_usuario' => $jefe]));
$logica->desactivarJefeParqueOrganizacion($primera, ['id_usuario' => $jefe]);
rechaza('SESION_INVALIDA', fn() => $logica->autenticar($sesion['token']));
rechaza('CUENTA_DESACTIVADA', fn() => $logica->iniciarSesion(['correo' => $alta['correo'], 'contrasena' => $clave]));
comprobar((int)$logica->jefesParqueOrganizacion($primera)['jefes'][0]['activo'] === 0);
