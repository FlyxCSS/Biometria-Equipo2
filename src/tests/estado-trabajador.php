<?php
/*
 * Nombre: estado-trabajador.php
 * Descripción: Verifica reactivación y aislamiento en MySQL local de pruebas; nunca modifica producción.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Prueba funcional de cambios de estado de trabajadores, entradas inválidas y separación entre parques.
 */
require_once dirname(__DIR__).'/business_logic/LogicaNegocio.php';
$config=configuracion();
if (($config['environment']??'')!=='local') throw new RuntimeException('Sólo entorno local.');
$db=conectar($config);
if($db->query('SELECT DATABASE()')->fetchColumn()!=='senda_test') throw new RuntimeException('Sólo senda_test.');
$parque=$db->query('SELECT id_parque,id_organizacion FROM PARQUES LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if(!$parque) throw new RuntimeException('Primero prepara los datos de integración.');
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
    if((int)$db->query('SELECT activo FROM USUARIOS WHERE id_usuario='.$id)->fetchColumn()!==1)throw new RuntimeException('No se activó.');
    $l->desactivarTrabajadorDelParque($jefe,['id_usuario'=>$id]);
    if((int)$db->query('SELECT activo FROM USUARIOS WHERE id_usuario='.$id)->fetchColumn()!==0)throw new RuntimeException('No se desactivó.');
    echo "Estado trabajador: reactivación, desactivación, rol, parque ajeno y entrada inválida correctos en MySQL local.\n";
} finally { $db->prepare('DELETE FROM USUARIOS WHERE id_usuario=?')->execute([$id]); }
