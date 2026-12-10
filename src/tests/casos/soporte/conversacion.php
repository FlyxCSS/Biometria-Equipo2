<?php
/*
 * Nombre: conversacion.php
 * Descripción: Conversación propia y ajena, restricciones por rol y cierre de consultas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require dirname(__DIR__, 2) . '/apoyo/DatosMysql.php';
$l = new LogicaNegocio($db, $config);
$jefe = ['rol'=>'jefe_parque','id_usuario'=>$cuentas['jefe']['id'],'id_parque'=>$parques[0],
    'nombre'=>'Jefe de prueba','email'=>$cuentas['jefe']['correo']];
$otro = array_replace($jefe, ['id_usuario'=>$cuentas['jefeOtro']['id'],'id_parque'=>$parques[1]]);
sql('INSERT INTO USUARIOS(nombre,email,id_rol) VALUES (?,?,(SELECT id_rol FROM ROLES WHERE codigo=?))',
    ['Técnico de prueba', 'tecnico-'.$sufijo.'@example.org', 'proveedor']);
$tecnico = ['rol'=>'proveedor','id_usuario'=>(int)$db->lastInsertId()];
$trabajador = array_replace($jefe, ['rol'=>'trabajador']);
$datos = ['asunto'=>'Sensor de prueba','mensaje'=>'Necesito revisar la conexión del sensor.'];
rechazar(fn()=> $l->crearHilo($trabajador,$datos), 'SIN_PERMISO');
rechazar(fn()=> $l->crearHilo($jefe,array_replace($datos,['mensaje'=>'Corto'])), 'DATOS_INVALIDOS');
$id = $l->crearHilo($jefe,$datos)['id_hilo'];
comprobar(count($l->verHilo($jefe,$id)['mensajes']) === 1, 'El hilo incluye el mensaje inicial.');
comprobar(count($l->listarHilos($jefe)['hilos']) === 1, 'El autor ve su consulta.');
comprobar($l->listarHilos($otro)['hilos'] === [], 'Otro jefe no ve la conversación.');
rechazo(fn()=> $l->verHilo($otro,$id), 404);
rechazar(fn()=> $l->listarHilos($trabajador), 'SIN_PERMISO');
$l->responderHilo($tecnico,$id,['texto'=>'Hemos revisado tu consulta de prueba.']);
comprobar($l->verHilo($jefe,$id)['hilo']['estado'] === 'respondido', 'Responder como técnico marca la consulta respondida.');
comprobar((int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES WHERE destinatario=?', [$jefe['email']])->fetchColumn() === 1, 'Se encola un aviso para el autor.');
$l->responderHilo($jefe,$id,['texto'=>'Gracias, envío más detalles.']);
comprobar(count($l->verHilo($jefe,$id)['mensajes']) === 3, 'Los mensajes se conservan en orden.');
rechazar(fn()=> $l->cambiarEstadoHilo($jefe,$id,['estado'=>'cerrado']), 'SIN_PERMISO');
rechazar(fn()=> $l->cambiarEstadoHilo($tecnico,$id,['estado'=>'otro']), 'DATOS_INVALIDOS');
$l->cambiarEstadoHilo($tecnico,$id,['estado'=>'cerrado']);
rechazar(fn()=> $l->responderHilo($jefe,$id,['texto'=>'Respuesta tardía']), 'DATOS_INVALIDOS');
comprobar(count($l->listarHilos($jefe,'cerrado')['hilos']) === 1, 'El filtro de cerrados incluye la consulta.');
$l->cambiarEstadoHilo($tecnico,$id,['estado'=>'abierto']);
comprobar($l->verHilo($jefe,$id)['hilo']['estado'] === 'abierto', 'El técnico puede reabrir la consulta.');

comprobar($l->verHilo($jefe,$id)['mensajes'][0]['id_autor']===$jefe['id_usuario'],'El cliente recibe el id del autor para alinear su mensaje.');
