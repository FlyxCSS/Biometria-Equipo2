<?php
/*
 * Nombre: administracion.php
 * Descripción: Comprueba edición y borrado físico de organizaciones, sus cuentas y mediciones de prueba.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */


require dirname(__DIR__,2).'/apoyo/DatosMysql.php';
$l=new LogicaNegocio($db,$config);$admin=['rol'=>'proveedor'];$u=['rol'=>'trabajador','id_usuario'=>$cuentas['trabajador']['id'],'id_parque'=>$parques[0],'id_organizacion'=>$organizacion];
$datos=['id_organizacion'=>$organizacion,'nombre'=>'Entidad editada '.$sufijo,'email_contacto'=>'contacto@example.org','llaveros_contratados'=>10];
rechazar(fn()=> $l->actualizarOrganizacion($u,$datos),'SIN_PERMISO');
rechazar(fn()=> $l->actualizarOrganizacion($admin,array_replace($datos,['llaveros_contratados'=>1])),'DATOS_INVALIDOS');
$l->actualizarOrganizacion($admin,$datos);
comprobar(sql('SELECT nombre FROM ORGANIZACIONES WHERE id_organizacion=?',[$organizacion])->fetchColumn()===$datos['nombre'],'La edición se guarda.');
$l->guardarMedicion($u,['nombre_micro'=>$ble,'tipo'=>'O3','valor'=>23,'unidad'=>'ppb','fecha_hora'=>'2026-01-02T12:00:00.000Z','latitud'=>39,'longitud'=>-.1,'simulada'=>true]);
$sesion=$l->iniciarSesion(['correo'=>$cuentas['trabajador']['correo'],'contrasena'=>$password]);
$l->eliminarOrganizacion($admin,['id_organizacion'=>$organizacion]);
comprobar(!sql('SELECT id_organizacion FROM ORGANIZACIONES WHERE id_organizacion=?',[$organizacion])->fetch(),'La organización se elimina físicamente.');
comprobar((int)sql('SELECT COUNT(*) FROM USUARIOS WHERE id_organizacion=?',[$organizacion])->fetchColumn()===0,'Sus cuentas se eliminan físicamente.');
comprobar((int)sql('SELECT COUNT(*) FROM MEDICIONES WHERE id_parque=?',[$parques[0]])->fetchColumn()===0,'El borrado definitivo retira sus mediciones.');
rechazo(fn()=> $l->autenticar($sesion['token']),401);
comprobar(!in_array($organizacion,array_column($l->organizacionesAdmin($admin)['organizaciones'],'id_organizacion'),true),'Una organización eliminada no aparece en los listados.');
