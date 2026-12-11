<?php
/*
 * Nombre: cuentas.php
 * Descripción: Activación y desactivación con restricción de rol y parque.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$sufijo = bin2hex(random_bytes(6));
sql('INSERT INTO ORGANIZACIONES(nombre,llaveros_contratados,email_contacto) VALUES (?,3,?)', ['Jefe '.$sufijo, 'jefe-'.$sufijo.'@example.org']);
$org = (int)$db->lastInsertId();
sql('INSERT INTO PARQUES(nombre,id_organizacion,cupo_llaveros) VALUES (?,?,3)', ['Parque '.$sufijo,$org]);
$parque = ['id_parque'=>(int)$db->lastInsertId(),'id_organizacion'=>$org];
$q=$db->prepare("INSERT INTO USUARIOS(nombre,email,id_rol,id_parque,id_organizacion,activo) VALUES('Prueba estado',?,(SELECT id_rol FROM ROLES WHERE codigo='trabajador'),?,?,0)");
$q->execute(['estado-'.bin2hex(random_bytes(6)).'@example.org',$parque['id_parque'],$parque['id_organizacion']]);
$id=(int)$db->lastInsertId(); $l=new LogicaNegocio($db,$config);
$jefe=['rol'=>'jefe_parque','id_parque'=>(int)$parque['id_parque']];
try {
    foreach([['rol'=>'jefe_parque','id_parque'=>0],['rol'=>'trabajador','id_parque'=>$jefe['id_parque']]] as $ajeno) {
        try{$l->desactivarTrabajadorDelParque($ajeno,['id_usuario'=>$id,'activo'=>true]); throw new RuntimeException('Acceso indebido.');}catch(ErrorDominio $e){}
    }
    try{$l->desactivarTrabajadorDelParque($jefe,['id_usuario'=>$id,'activo'=>'true']);throw new RuntimeException('Estado inválido permitido.');}catch(ErrorDominio $e){}
    $l->desactivarTrabajadorDelParque($jefe,['id_usuario'=>$id,'activo'=>true]);
    comprobar((int)$db->query('SELECT activo FROM USUARIOS WHERE id_usuario='.$id)->fetchColumn()===1, 'La cuenta debe quedar activa.');
    $l->desactivarTrabajadorDelParque($jefe,['id_usuario'=>$id]);
    comprobar((int)$db->query('SELECT activo FROM USUARIOS WHERE id_usuario='.$id)->fetchColumn()===0, 'La cuenta debe quedar inactiva.');

} finally { $db->prepare('DELETE FROM USUARIOS WHERE id_usuario=?')->execute([$id]); }
