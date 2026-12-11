<?php
/*
 * Nombre: organizacion.php
 * Descripción: Reasignación y baja de jefes y consulta de guardabosques por organización.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */


require dirname(__DIR__,2).'/apoyo/DatosMysql.php';
$l=new LogicaNegocio($db,$config);$responsable=['rol'=>'organizacion','id_organizacion'=>$organizacion];$ajeno=['rol'=>'organizacion','id_organizacion'=>$otraOrganizacion];
sql('INSERT INTO PARQUES(nombre,id_organizacion,cupo_llaveros) VALUES (?,?,0)',['Segundo parque',$organizacion]);$destino=(int)$db->lastInsertId();
$id=$cuentas['jefe']['id'];$datos=['id_usuario'=>$id,'nombre'=>'Jefe editado','correo'=>$cuentas['jefe']['correo'],'id_parque'=>$destino,'activo'=>true];
rechazar(fn()=> $l->actualizarJefeParqueOrganizacion($ajeno,$datos),'PARQUE_NO_DISPONIBLE');
$l->actualizarJefeParqueOrganizacion($responsable,$datos);
comprobar((int)sql('SELECT id_parque FROM USUARIOS WHERE id_usuario=?',[$id])->fetchColumn()===$destino,'El jefe puede reasignarse a un parque propio.');
$datos['activo']=false;$l->actualizarJefeParqueOrganizacion($responsable,$datos);
rechazar(fn()=> $l->iniciarSesion(['correo'=>$datos['correo'],'contrasena'=>$password]),'CUENTA_DESACTIVADA');
$datos['activo']=true;$l->actualizarJefeParqueOrganizacion($responsable,$datos);
comprobar($l->iniciarSesion(['correo'=>$datos['correo'],'contrasena'=>$password])['usuario']['rol']==='jefe_parque','La cuenta se reactiva.');
rechazar(fn()=> $l->eliminarJefeParqueOrganizacion($ajeno,['id_usuario'=>$id]),'CUENTA_NO_EXISTE');
$l->eliminarJefeParqueOrganizacion($responsable,['id_usuario'=>$id]);
comprobar($l->jefesParqueOrganizacion($responsable)['jefes']===[],'El jefe eliminado sale del listado.');
comprobar(count($l->guardabosquesOrganizacion($responsable)['trabajadores'])===2,'El listado de guardabosques está aislado por organización.');
rechazar(fn()=> $l->guardabosquesOrganizacion(['rol'=>'jefe_parque']),'SIN_PERMISO');
