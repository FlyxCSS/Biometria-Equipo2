<?php
/*
 * Nombre: paneles-test.php
 * Descripción: Edición, archivo, altas por enlace y sincronización de rutas de los paneles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require __DIR__.'/apoyo/Pruebas.php';
require __DIR__.'/apoyo/Mysql.php';
$suite=new Pruebas('Gestión y rutas de los paneles');$contexto=[];
$suite->caso('Preparación: MySQL local',function()use(&$contexto):void{$contexto=entornoMysql();});
if(!isset($contexto['db']))$suite->terminar();
foreach(['administracion'=>'Organizaciones: edición, desactivación y borrado definitivo','organizacion'=>'Jefes: reasignación, borrado definitivo y separación de organizaciones','rutas'=>'Rutas: GPS, idempotencia, consultas y ámbito del parque'] as $archivo=>$titulo){
    $suite->caso($titulo,function()use(&$contexto,$archivo):void{ejecutarCaso(__DIR__.'/casos/paneles/'.$archivo.'.php',$contexto);});
}
$suite->terminar();
