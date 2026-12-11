<?php
/*
 * Nombre: rutas.php
 * Descripción: Validación GPS, idempotencia y autorización de recorridos reales.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */


require dirname(__DIR__,2).'/apoyo/DatosMysql.php';
$l=new LogicaNegocio($db,$config);$u=['rol'=>'trabajador','id_usuario'=>$cuentas['trabajador']['id'],'id_parque'=>$parques[0],'id_organizacion'=>$organizacion];
$jefe=['rol'=>'jefe_parque','id_parque'=>$parques[0]];$otro=['rol'=>'jefe_parque','id_parque'=>$parques[1]];
$inicio=1767355200000;$ruta=['clave_cliente'=>'ruta-'.$sufijo,'inicio'=>$inicio,'fin'=>$inicio+60000,'sensor'=>$ble,'puntos'=>[
    ['latitud'=>39.0,'longitud'=>-.1,'fecha'=>$inicio,'segmento'=>1],['latitud'=>39.0001,'longitud'=>-.1,'fecha'=>$inicio+30000,'segmento'=>1]]];
$primera=$l->guardarRecorrido($u,$ruta);$reintento=$l->guardarRecorrido($u,$ruta);
comprobar($primera===$reintento,'Reintentar no crea otra ruta.');
comprobar((int)sql('SELECT COUNT(*) FROM RUTAS WHERE id_usuario=?',[$u['id_usuario']])->fetchColumn()===1,'Una ruta por clave y cuenta.');
rechazar(fn()=> $l->guardarRecorrido($jefe,$ruta),'SIN_PERMISO');
$invalida=$ruta;$invalida['puntos'][0]['latitud']=100;
rechazar(fn()=> $l->guardarRecorrido($u,$invalida),'DATOS_INVALIDOS');
$invalida=$ruta;$invalida['fin']=$inicio-1;
rechazar(fn()=> $l->guardarRecorrido($u,$invalida),'DATOS_INVALIDOS');
$invalida=$ruta;$invalida['sensor']=$bleSegundo;
rechazar(fn()=> $l->guardarRecorrido($u,$invalida),'LLAVERO_NO_AUTORIZADO');
$listado=$l->recorridosDelParque($jefe,[]);comprobar($listado['total']===1 && $listado['rutas'][0]['kilometros']>0,'Distancia calculada de los puntos reales.');
comprobar($l->recorridosDelParque($otro,[])['total']===0,'Otro parque no ve la ruta.');
$detalle=$l->verRecorrido($jefe,$primera['id_ruta']);comprobar(count($detalle['ruta']['puntos'])===2,'El detalle conserva las posiciones.');
rechazo(fn()=> $l->verRecorrido($otro,$primera['id_ruta']),404);
rechazar(fn()=> $l->recorridosDelParque($u,[]),'SIN_PERMISO');
