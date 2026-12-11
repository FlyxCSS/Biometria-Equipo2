<?php
/*
 * Nombre: rutas-http.php
 * Descripción: Recorre la API de sincronización, listado y detalle de rutas con sesiones locales reales.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Comprueba el contrato Android/REST y el aislamiento de los recorridos entre parques.
 */

$inicioRuta = 1767355200000;
$rutaHttp = ['clave_cliente'=>'http-'.$sufijo,'inicio'=>$inicioRuta,'fin'=>$inicioRuta+60000,'sensor'=>null,'puntos'=>[
    ['latitud'=>39.0,'longitud'=>-.1,'fecha'=>$inicioRuta,'segmento'=>1],
    ['latitud'=>39.0001,'longitud'=>-.1,'fecha'=>$inicioRuta+30000,'segmento'=>1],
]];
$guardada=pedir('POST','/recorridos',$rutaHttp,$tokens['trabajador'],200)['data'];
$reintento=pedir('POST','/recorridos',$rutaHttp,$tokens['trabajador'],200)['data'];
comprobar($guardada===$reintento && $guardada['guardada']===true,'Reintentar el POST conserva el mismo recorrido confirmado.');
$rutaUrl='/parque/rutas/'.$guardada['id_ruta'];
$detalle=pedir('GET',$rutaUrl,null,$tokens['jefe'],200)['data'];
comprobar(count($detalle['ruta']['puntos'])===2,'El detalle HTTP devuelve los puntos guardados.');
pedir('GET',$rutaUrl,null,$tokens['jefeOtro'],404);
pedir('GET','/parque/rutas',null,$tokens['trabajador'],403);
pedir('POST','/recorridos',$rutaHttp,$tokens['jefe'],403);
