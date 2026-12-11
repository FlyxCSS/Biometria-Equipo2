<?php
/*
 * Nombre: mapa.php
 * Descripción: Filtros de parques y fechas, estadísticas y separación de organizaciones.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE PARQUES(id_parque INT,id_organizacion INT,nombre TEXT); CREATE TABLE USUARIOS(id_usuario INT,id_parque INT,nombre TEXT); CREATE TABLE MEDICIONES(fecha_hora TEXT,id_llavero TEXT,nombre_micro TEXT,valor REAL,unidad TEXT,latitud REAL,longitud REAL,simulada INT,tipo TEXT,id_usuario INT,id_parque INT)');
$db->exec("INSERT INTO PARQUES VALUES(1,1,'Uno'),(2,1,'Dos'),(3,2,'Ajeno'); INSERT INTO MEDICIONES VALUES('2026-12-07 10:00:00','S1','S1',10,'ppb',39,-.1,0,'O3',1,1),('2026-12-07 11:00:00','S2','S2',30,'ppb',39.01,-.1,1,'O3',2,2),('2026-12-07 12:00:00','S3','S3',999,'ppb',40,-.2,0,'O3',3,3)");
$l = new LogicaNegocio($db, []);
$org = ['rol'=>'organizacion','id_organizacion'=>1,'id_parque'=>null];
$jefe = ['rol'=>'jefe_parque','id_organizacion'=>1,'id_parque'=>1];
$r = $l->historialDelParque($org, []);
comprobar($r['resumen']['total'] === 2 && $r['resumen']['media'] === 20.0,
    'El resumen usa únicamente las dos lecturas de la organización.');
comprobar(count($r['parques']) === 2 && $r['simuladas'] === 1,
    'Se devuelven sus parques y se identifica la lectura simulada.');
comprobar((float)$r['serie'][0]['media'] === 20.0, 'La serie diaria coincide con las lecturas.');
comprobar(isset($r['puntos'][0]['ultima']), 'Los puntos incluyen la fecha de última captura.');
comprobar($l->historialDelParque($org, ['parques'=>'1'])['resumen']['total'] === 1, 'Filtrar un parque limita el resumen.');
comprobar($l->historialDelParque($org, ['parques'=>'1,2'])['resumen']['total'] === 2, 'Se pueden seleccionar varios parques propios.');
comprobar($l->historialDelParque($jefe, [])['resumen']['total'] === 1, 'El jefe solo recibe su parque.');
comprobar($l->historialDelParque($jefe, ['desde'=>'2026-12-08'])['resumen']['media'] === null, 'Sin datos, la media es nula y no cero.');
foreach ([[$org,['parques'=>'3']], [$jefe,['parques'=>'2']], [['rol'=>'trabajador'],[]],
    [$org,['parques'=>['1']]], [$org,['desde'=>'2026-02-30']],
    [$org,['desde'=>'2026-12-08','hasta'=>'2026-12-07']]] as [$usuario,$filtros]) {
    try { $l->historialDelParque($usuario,$filtros); }
    catch (ErrorDominio $e) { comprobar(true, 'Filtro o acceso inválido rechazado.'); continue; }
    throw new RuntimeException('Se aceptó un filtro inválido o acceso ajeno: ' . json_encode($filtros));
}
