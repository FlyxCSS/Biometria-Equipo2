<?php
/*
 * Nombre: sesion-mediciones.php
 * Descripción: Contrato directo de sesiones y guardado de lecturas, sin pasar por HTTP.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require dirname(__DIR__, 2) . '/apoyo/DatosMysql.php';
$l = new LogicaNegocio($db, $config);
$acceso = $l->iniciarSesion(['correo'=>$cuentas['trabajador']['correo'],'contrasena'=>$password]);
$u = $l->autenticar($acceso['token']);
$perfil = $l->consultarSesion($u);
comprobar($perfil['usuario']['llavero'] === $ble, 'El perfil devuelve el sensor asignado.');
comprobar(!isset($perfil['usuario']['password_hash'], $perfil['token']), 'Consultar sesión no vuelve a publicar secretos.');
$datos = ['nombre_micro'=>$ble,'tipo'=>'O3','valor'=>33,'unidad'=>'ppb',
    'fecha_hora'=>'2026-01-02T10:00:00.000Z','latitud'=>39.0,'longitud'=>-0.1,'simulada'=>true];
$l->guardarMedicion($u, $datos);
$l->guardarMedicion($u, $datos);
comprobar((int)sql('SELECT COUNT(*) FROM MEDICIONES WHERE id_llavero=?', ['LL-'.$sufijo])->fetchColumn() === 1, 'Repetir una lectura no duplica el registro.');
comprobar($l->historialMediciones($u)['mediciones'][0]['valor'] === 33, 'El historial devuelve lo guardado.');
$jefe = ['rol'=>'jefe_parque','id_parque'=>$parques[0]];
comprobar($l->ultimaMedicion($jefe, $parques[0])['medicion']['valor'] === 33, 'Última lectura del parque.');
rechazo(fn()=> $l->guardarMedicion($u, array_replace($datos, ['valor'=>34])), 409);
rechazo(fn()=> $l->guardarMedicion($u, array_replace($datos, ['latitud'=>100])), 422);
rechazo(fn()=> $l->ultimaMedicion($jefe, $parques[1]), 404);
$l->cerrarSesion($u);
rechazo(fn()=> $l->autenticar($acceso['token']), 401);
