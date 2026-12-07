<?php
/*
 * Nombre: mapa.php
 * Descripción: Prueba consultas ambientales en SQLite aislada para detectar fugas entre parques y organizaciones.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Fecha: 07/12/2026
 * Aportación: Verificación de filtros, permisos, resumen, serie y simulaciones.
 */
/** Prueba aislada del mapa: autoría Equipo 2 (ver AUTHORS.md). Entrada: SQLite ficticia; salida: aserciones o error. */
require_once dirname(__DIR__).'/communication/ContextoWeb.php';
require_once dirname(__DIR__).'/business_logic/LogicaNegocio.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE PARQUES(id_parque INT,id_organizacion INT,nombre TEXT); CREATE TABLE USUARIOS(id_usuario INT,id_parque INT,nombre TEXT); CREATE TABLE MEDICIONES(fecha_hora TEXT,id_llavero TEXT,nombre_micro TEXT,valor REAL,unidad TEXT,latitud REAL,longitud REAL,simulada INT,tipo TEXT,id_usuario INT,id_parque INT)');
$db->exec("INSERT INTO PARQUES VALUES(1,1,'Uno'),(2,1,'Dos'),(3,2,'Ajeno'); INSERT INTO MEDICIONES VALUES('2026-12-07 10:00:00','S1','S1',10,'ppb',39,-.1,0,'O3',1,1),('2026-12-07 11:00:00','S2','S2',30,'ppb',39.01,-.1,1,'O3',2,2),('2026-12-07 12:00:00','S3','S3',999,'ppb',40,-.2,0,'O3',3,3)");
$l=new LogicaNegocio($db,[]); $org=['rol'=>'organizacion','id_organizacion'=>1,'id_parque'=>null]; $jefe=['rol'=>'jefe_parque','id_organizacion'=>1,'id_parque'=>1];
function exigir($b){if(!$b)throw new RuntimeException('Fallo de aislamiento o estadística');}
$r=$l->historialDelParque($org,[]); exigir($r['resumen']['total']===2&&$r['resumen']['media']===20.0&&count($r['parques'])===2&&$r['simuladas']===1); exigir((float)$r['serie'][0]['media']===20.0); exigir(isset($r['puntos'][0]['ultima']));
exigir($l->historialDelParque($org,['parques'=>'1'])['resumen']['total']===1);
exigir($l->historialDelParque($org,['parques'=>'1,2'])['resumen']['total']===2);
exigir($l->historialDelParque($jefe,[])['resumen']['total']===1);
exigir($l->historialDelParque($jefe,['desde'=>'2026-12-08'])['resumen']['media']===null);
foreach([[$org,['parques'=>'3']],[$jefe,['parques'=>'2']],[['rol'=>'trabajador'],[]],[$org,['parques'=>['1']]],[$org,['desde'=>'2026-02-30']],[$org,['desde'=>'2026-12-08','hasta'=>'2026-12-07']]] as [$u,$f]){try{$l->historialDelParque($u,$f);throw new RuntimeException('Filtro o acceso indebido permitido');}catch(ErrorDominio $e){}}
echo "Mapa: aislamiento por parque/organización, multiselección, estadísticas, simulaciones, fechas y entradas inválidas correctos.\n";
