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
$alta=['nombre'=>'Entidad '.$sufijo,'email_contacto'=>'contacto@example.org','llaveros_contratados'=>10,'nombre_responsable'=>'Responsable de pruebas','correo_responsable'=>"gestor-$sufijo@example.org"];
foreach (['trabajador','jefe_parque','organizacion'] as $rol) {
    rechazar(fn()=> $l->registrarOrganizacion(['rol'=>$rol],$alta),'SIN_PERMISO');
    rechazar(fn()=> $l->organizacionesAdmin(['rol'=>$rol]),'SIN_PERMISO');
    rechazar(fn()=> $l->llaverosAdmin(['rol'=>$rol]),'SIN_PERMISO');
    rechazar(fn()=> $l->registrarLlaveroAdmin(['rol'=>$rol],[]),'SIN_PERMISO');
}
foreach (['nombre','nombre_responsable','email_contacto','correo_responsable'] as $campo) rechazar(fn()=> $l->registrarOrganizacion($admin,array_replace($alta,[$campo=>''])),'DATOS_INVALIDOS',$campo);
foreach ([-1,1.5,'2',true,2147483648,7,20] as $v) rechazar(fn()=> $l->registrarOrganizacion($admin,array_replace($alta,['llaveros_contratados'=>$v])),'DATOS_INVALIDOS','llaveros_contratados');
$primera=$l->registrarOrganizacion($admin,$alta); $org=$primera['id_organizacion'];
$segunda=$l->registrarOrganizacion($admin,array_replace($alta,['correo_responsable'=>"otro-$sufijo@example.org"]));
verificar($segunda['id_organizacion']!==$org,'ID automático único');
$cuenta=sql('SELECT u.*,r.codigo FROM USUARIOS u JOIN ROLES r USING(id_rol) WHERE id_usuario=?',[$primera['id_usuario']])->fetch();
verificar((int)$cuenta['id_organizacion']===$org && $cuenta['codigo']==='organizacion' && $cuenta['id_parque']===null,'Responsable asociado sin parque');
verificar($cuenta['password_hash']===null && !(bool)$cuenta['debe_cambiar_contrasena'],'Cuenta pendiente de establecer contraseña por enlace, sin clave inicial');
verificar((int)sql('SELECT COUNT(*) FROM TOKENS_ACCESO WHERE id_usuario=? AND finalidad=?',[$primera['id_usuario'],'alta'])->fetchColumn()===1,'Enlace de alta transaccional');
verificar((int)sql('SELECT COUNT(*) FROM CORREOS_PENDIENTES WHERE destinatario=?',[$alta['correo_responsable']])->fetchColumn()===1,'Buzón transaccional');
$antes=(int)sql('SELECT COUNT(*) FROM ORGANIZACIONES')->fetchColumn();
rechazar(fn()=> $l->registrarOrganizacion($admin,$alta),'ALTA_NO_DISPONIBLE','correo_responsable');
verificar((int)sql('SELECT COUNT(*) FROM ORGANIZACIONES')->fetchColumn()===$antes,'Correo duplicado revierte organización');
$parques=[];
foreach ([$org,$segunda['id_organizacion']] as $o) { sql('INSERT INTO PARQUES(nombre,id_organizacion,cupo_llaveros) VALUES (?,?,2)',['Parque de prueba '.$sufijo,$o]); $parques[]=(int)$db->lastInsertId(); }
$ll=['id_llavero'=>'LL-'.$sufijo,'identificador_ble'=>'BLE-'.$sufijo,'id_organizacion'=>$org];
rechazar(fn()=> $l->registrarLlaveroAdmin($admin,array_replace($ll,['id_organizacion'=>2147483647])),'ORGANIZACION_NO_EXISTE');
$l->registrarLlaveroAdmin($admin,$ll);
verificar((int)sql('SELECT COUNT(*) FROM LLAVEROS WHERE id_organizacion=? AND id_parque IS NULL',[$org])->fetchColumn()===1,'Solo se registra el llavero manual; el contrato es un cupo');
$res=$l->organizacionesAdmin($admin);$o=array_values(array_filter($res['organizaciones'],fn($o)=>$o['id_organizacion']===$org))[0];verificar($o['llaveros_registrados']===1,'Contador incluye inventario sin parque');
$l->cambiarCupoOrganizacion(['rol'=>'organizacion','id_organizacion'=>$org],['id_parque'=>$parques[0],'cupo_llaveros'=>3]);
verificar((int)sql('SELECT COUNT(*) FROM LLAVEROS WHERE id_parque=?',[$parques[0]])->fetchColumn()===3,'El cupo distribuye los primeros tres llaveros');

$propia=['rol'=>'organizacion','id_organizacion'=>$org];
$existentes=sql('SELECT id_llavero FROM LLAVEROS WHERE id_parque=? ORDER BY id_llavero',[$parques[0]])->fetchAll(PDO::FETCH_COLUMN);
$otra=['rol'=>'organizacion','id_organizacion'=>$segunda['id_organizacion']];
$l->cambiarCupoOrganizacion($otra,['id_parque'=>$parques[1],'cupo_llaveros'=>2]);
$max=(int)sql("SELECT MAX(CAST(SUBSTRING(identificador_ble,3) AS UNSIGNED)) FROM LLAVEROS WHERE identificador_ble REGEXP '^S-[0-9]+$'")->fetchColumn();
$l->cambiarCupoOrganizacion($propia,['id_parque'=>$parques[0],'cupo_llaveros'=>6]);
$actuales=sql('SELECT id_llavero FROM LLAVEROS WHERE id_parque=?',[$parques[0]])->fetchAll(PDO::FETCH_COLUMN);
verificar(count($actuales)===6 && !array_diff($existentes,$actuales),'Aumentar el cupo conserva todos los llaveros anteriores');
for($i=1;$i<=3;$i++)verificar(in_array('S-'.str_pad((string)($max+$i),3,'0',STR_PAD_LEFT),$actuales,true),'Los nuevos continúan el correlativo global tras otro parque');
$l->cambiarCupoOrganizacion($propia,['id_parque'=>$parques[0],'cupo_llaveros'=>6]);
verificar((int)sql('SELECT COUNT(*) FROM LLAVEROS WHERE id_parque=?',[$parques[0]])->fetchColumn()===6,'Repetir el cupo no duplica dispositivos');
rechazar(fn()=> $l->cambiarCuentaOrganizacion(['rol'=>'trabajador'],['id_organizacion'=>$org,'activo'=>false]),'SIN_PERMISO');
$l->cambiarCuentaOrganizacion($admin,['id_organizacion'=>$org,'activo'=>false]);
verificar((int)sql('SELECT activo FROM USUARIOS WHERE id_usuario=?',[$primera['id_usuario']])->fetchColumn()===0,'Desactivar conserva la cuenta');
$l->cambiarCuentaOrganizacion($admin,['id_organizacion'=>$org,'activo'=>true]);
verificar((int)sql('SELECT activo FROM USUARIOS WHERE id_usuario=?',[$primera['id_usuario']])->fetchColumn()===1,'Reactivar restaura la cuenta');
