<?php
/*
 * Nombre: historial.php
 * Descripción: Paginación, cursores y separación del historial del trabajador.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE MEDICIONES(fecha_hora TEXT,id_llavero TEXT,nombre_micro TEXT,valor INT,unidad TEXT,latitud REAL,longitud REAL,simulada INT,id_usuario INT,id_parque INT,tipo TEXT)');
$q=$db->prepare('INSERT INTO MEDICIONES VALUES(?,?,?,?,?,?,?,?,?,?,?)');
for($i=1;$i<=45;$i++) $q->execute(['2026-11-19 10:00:00.000',sprintf('S-%03d',$i),sprintf('S-%03d',$i),42,'ppb',39,-.1,0,1,1,'O3']);
$q->execute(['2026-11-19 10:00:00.000','OTHER','OTHER',99,'ppb',39,-.1,0,2,1,'O3']);
$l=new LogicaNegocio($db,[]);$u=['rol'=>'trabajador','id_usuario'=>1,'id_parque'=>1];$seen=[];$cursor=null;$n=0;
do {
    $page = $l->historialMediciones($u, $cursor);
    foreach ($page['mediciones'] as $m) {
        comprobar(!isset($seen[$m['nombre_micro']]), 'Una lectura no debe repetirse entre páginas.');
        comprobar($m['nombre_micro'] !== 'OTHER', 'El historial excluye lecturas de otras cuentas.');
        $seen[$m['nombre_micro']] = true;
    }
    $cursor = $page['siguiente'];
    $n++;
    comprobar($n <= 3, 'La paginación debe terminar después de tres páginas.');
} while ($cursor !== null);
comprobar(count($seen) === 45 && $n === 3, 'Deben recibirse 45 lecturas en tres páginas.');
foreach (['invalid', base64_encode('[1,2]'), str_repeat('a',1025)] as $bad) {
    rechazo(fn()=> $l->historialMediciones($u, $bad), 422);
}
rechazo(fn()=> $l->historialMediciones(array_replace($u, ['rol'=>'jefe_parque'])), 403);
