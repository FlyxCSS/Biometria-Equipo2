<?php
/*
 * Nombre: contrato-rest.php
 * Descripción: Comprueba rutas de administración con una sesión real.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// La API usa una sesión real; las pruebas de login pertenecen a su propia historia.
$correoAdmin="admin-$sufijo@example.org";
sql('INSERT INTO USUARIOS(nombre,email,password_hash,id_rol) VALUES (?,?,?,(SELECT id_rol FROM ROLES WHERE codigo=?))',
    ['Administrador de pruebas',$correoAdmin,password_hash($clave,PASSWORD_BCRYPT),'proveedor']);
$token=pedir('POST','/sesiones',['correo'=>$correoAdmin,'contrasena'=>$clave],'',200)['data']['token'];
pedir('GET','/admin/organizaciones',null,'',401);
pedir('GET','/admin/organizaciones',null,$token,200);
pedir('GET','/admin/llaveros',null,$token,200);
$altaRest=pedir('POST','/admin/organizaciones',array_replace($alta,['correo_responsable'=>"rest-$sufijo@example.org"]),$token,201);
verificar(isset($altaRest['data']['id_organizacion']),'REST devuelve ID de organización');
$bloqueo=pedir('POST','/admin/llaveros',array_replace($ll,['id_llavero'=>'REST-'.$sufijo,'identificador_ble'=>'RESTBLE-'.$sufijo,'id_organizacion'=>$altaRest['data']['id_organizacion']]),$token,409);
verificar(($bloqueo['error']['codigo']??'')==='ESQUEMA_PARQUE_REQUERIDO','REST informa el bloqueo del esquema');
