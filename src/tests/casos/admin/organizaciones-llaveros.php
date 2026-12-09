<?php
/*
 * Nombre: organizaciones-llaveros.php
 * Descripción: Altas administrativas, límites, duplicados y permisos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$l = new LogicaNegocio($db, $config);
$admin = ['rol' => 'proveedor'];
$sufijo=bin2hex(random_bytes(5)); $clave='Roble!Nube57Verde';
$alta=['nombre'=>'Entidad '.$sufijo,'email_contacto'=>'contacto@example.org','llaveros_contratados'=>2,'nombre_responsable'=>'Responsable de pruebas','correo_responsable'=>"gestor-$sufijo@example.org",'contrasena_inicial'=>$clave];
foreach (['trabajador','jefe_parque','organizacion'] as $rol) {
    rechazar(fn()=> $l->registrarOrganizacion(['rol'=>$rol],$alta),'SIN_PERMISO');
    rechazar(fn()=> $l->organizacionesAdmin(['rol'=>$rol]),'SIN_PERMISO');
    rechazar(fn()=> $l->llaverosAdmin(['rol'=>$rol]),'SIN_PERMISO');
    rechazar(fn()=> $l->registrarLlaveroAdmin(['rol'=>$rol],[]),'SIN_PERMISO');
}
foreach (['nombre','nombre_responsable','email_contacto','correo_responsable'] as $campo) rechazar(fn()=> $l->registrarOrganizacion($admin,array_replace($alta,[$campo=>''])),'DATOS_INVALIDOS',$campo);
foreach ([-1,1.5,'2',true,2147483648] as $v) rechazar(fn()=> $l->registrarOrganizacion($admin,array_replace($alta,['llaveros_contratados'=>$v])),'DATOS_INVALIDOS','llaveros_contratados');
$primera=$l->registrarOrganizacion($admin,$alta); $org=$primera['id_organizacion'];
$segunda=$l->registrarOrganizacion($admin,array_replace($alta,['correo_responsable'=>"otro-$sufijo@example.org"]));
verificar($segunda['id_organizacion']!==$org,'ID automático único');
$cuenta=sql('SELECT u.*,r.codigo FROM USUARIOS u JOIN ROLES r USING(id_rol) WHERE id_usuario=?',[$primera['id_usuario']])->fetch();
verificar((int)$cuenta['id_organizacion']===$org && $cuenta['codigo']==='organizacion' && $cuenta['id_parque']===null,'Responsable asociado sin parque');
verificar(password_verify($clave,$cuenta['password_hash']) && (bool)$cuenta['debe_cambiar_contrasena'],'Hash y cambio obligatorio');
verificar((int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES WHERE destinatario=?',[$alta['correo_responsable']])->fetchColumn()===1,'Buzón transaccional');
$antes=(int)sql('SELECT COUNT(*) FROM ORGANIZACIONES')->fetchColumn();
rechazar(fn()=> $l->registrarOrganizacion($admin,$alta),'ALTA_NO_DISPONIBLE','correo_responsable');
verificar((int)sql('SELECT COUNT(*) FROM ORGANIZACIONES')->fetchColumn()===$antes,'Correo duplicado revierte organización');
$parques=[];
foreach ([$org,$segunda['id_organizacion']] as $o) { sql('INSERT INTO PARQUES(nombre,id_organizacion,cupo_llaveros) VALUES (?,?,2)',['Parque de prueba '.$sufijo,$o]); $parques[]=(int)$db->lastInsertId(); }
$ll=['id_llavero'=>'LL-'.$sufijo,'identificador_ble'=>'BLE-'.$sufijo,'id_organizacion'=>$org];
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['id_organizacion'=>2147483647])),'ORGANIZACION_NO_EXISTE');
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,$ll),'ESQUEMA_PARQUE_REQUERIDO');
verificar((int)sql('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=?',[$org])->fetchColumn()===0,'El bloqueo no crea llaveros ni asigna parques');
// Los registros siguientes son fixtures de prueba, no parte del flujo de alta HU-02.
sql('INSERT INTO LLAVEROS(id_llavero,identificador_ble,id_organizacion,id_parque) VALUES (?,?,?,?)',[$ll['id_llavero'],$ll['identificador_ble'],$org,$parques[0]]);
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['identificador_ble'=>'otro-'.$sufijo])),'LLAVERO_DUPLICADO','id_llavero');
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['id_llavero'=>'otro-'.$sufijo])),'LLAVERO_DUPLICADO','identificador_ble');
sql('INSERT INTO LLAVEROS(id_llavero,identificador_ble,id_organizacion,id_parque) VALUES (?,?,?,?)',['SEGUNDO-'.$sufijo,'SEGUNDO-BLE-'.$sufijo,$org,$parques[0]]);
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['id_llavero'=>'EXTRA-'.$sufijo,'identificador_ble'=>'EXTRABLE-'.$sufijo])),'LIMITE_CONTRATADO');
$res=$l->organizacionesAdmin($admin); $o=array_values(array_filter($res['organizaciones'],fn($o)=>$o['id_organizacion']===$org))[0]; verificar($o['llaveros_registrados']===2,'Contadores reales');
