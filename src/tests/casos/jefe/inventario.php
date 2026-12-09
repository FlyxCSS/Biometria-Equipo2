<?php
/*
 * Nombre: inventario.php
 * Descripción: Inventario, asignación exclusiva y liberación de sensores en el parque.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

require dirname(__DIR__, 2) . '/apoyo/DatosMysql.php';
$l = new LogicaNegocio($db, $config);
$jefe = ['rol'=>'jefe_parque','id_parque'=>$parques[0]];
$ajeno = ['rol'=>'jefe_parque','id_parque'=>$parques[1]];
$trabajador = ['rol'=>'trabajador','id_usuario'=>$cuentas['trabajador']['id'], 'id_parque'=>$parques[0]];
$inventario = $l->llaverosDelParque($jefe)['llaveros'];
comprobar(count($inventario) === 2, 'El inventario contiene solo los dos sensores propios.');
comprobar($l->llaverosDelParque($ajeno)['llaveros'] === [], 'El otro jefe no ve estos sensores.');
comprobar(count($l->trabajadoresDelParque($jefe)['trabajadores']) === 2, 'Solo se listan trabajadores del parque, no jefes.');
rechazar(fn()=> $l->llaverosDelParque($trabajador), 'SIN_PERMISO');
$asignacion = ['id_llavero'=>'LL-'.$sufijo,'id_usuario'=>$cuentas['trabajador']['id']];
rechazar(fn()=> $l->liberarLlaveroDelParque($ajeno, $asignacion), 'LLAVERO_OCUPADO');
rechazar(fn()=> $l->liberarLlaveroDelParque($jefe, array_replace($asignacion, ['id_usuario'=>$cuentas['segundo']['id']])), 'LLAVERO_OCUPADO');
$l->liberarLlaveroDelParque($jefe, $asignacion);
comprobar(sql('SELECT id_usuario FROM LLAVEROS WHERE id_llavero=?', [$asignacion['id_llavero']])->fetchColumn() === null, 'Liberar elimina la asignación en MySQL.');
rechazar(fn()=> $l->asignarLlaveroDelParque($jefe, array_replace($asignacion, ['id_usuario'=>$cuentas['otro']['id']])), 'LLAVERO_OCUPADO');
rechazar(fn()=> $l->asignarLlaveroDelParque($jefe, array_replace($asignacion, ['id_usuario'=>$cuentas['segundo']['id']])), 'YA_TIENE_LLAVERO');
$l->asignarLlaveroDelParque($jefe, $asignacion);
comprobar((int)sql('SELECT id_usuario FROM LLAVEROS WHERE id_llavero=?', [$asignacion['id_llavero']])->fetchColumn() === $cuentas['trabajador']['id'], 'Asignar actualiza el propietario real.');
rechazar(fn()=> $l->asignarLlaveroDelParque($jefe, $asignacion), 'LLAVERO_OCUPADO');
$l->desactivarTrabajadorDelParque($jefe, ['id_usuario'=>$cuentas['trabajador']['id']]);
comprobar(sql('SELECT id_usuario FROM LLAVEROS WHERE id_llavero=?', [$asignacion['id_llavero']])->fetchColumn() === null, 'Desactivar deja el sensor libre.');
