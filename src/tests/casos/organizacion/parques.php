<?php
/*
 * Nombre: parques.php
 * Descripción: Crear, editar, eliminar y aislar parques por organización.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$parque = $logica->crearParqueOrganizacion($primera, ['nombre' => 'Uno', 'ubicacion' => 'Valencia', 'id_organizacion' => $segunda['id_organizacion']])['id_parque'];
$otro = $logica->crearParqueOrganizacion($primera, ['nombre' => 'Dos', 'ubicacion' => 'Pego'])['id_parque'];
$ajeno = $logica->crearParqueOrganizacion($segunda, ['nombre' => 'Ajeno', 'ubicacion' => 'Otra'])['id_parque'];
$temporal = $logica->crearParqueOrganizacion($primera, ['nombre' => 'Temporal', 'ubicacion' => 'Pego', 'cupo_llaveros' => 0])['id_parque'];
comprobar($logica->parquesOrganizacion($primera)['disponibles'] === 5);
rechaza('LIMITE_CONTRATADO', fn() => $logica->crearParqueOrganizacion($primera,
    ['nombre' => 'Exceso', 'ubicacion' => 'Pego', 'cupo_llaveros' => 6]));
$logica->actualizarParqueOrganizacion($primera, ['id_parque' => $temporal, 'nombre' => 'Editado', 'ubicacion' => 'Gandia', 'cupo_llaveros' => 0]);
$editado = array_column($logica->parquesOrganizacion($primera)['parques'], null, 'id_parque')[$temporal];
comprobar($editado['nombre'] === 'Editado' && $editado['ubicacion'] === 'Gandia' && $editado['cupo_llaveros'] === 0);
rechaza('PARQUE_NO_DISPONIBLE', fn() => $logica->eliminarParqueOrganizacion($segunda, ['id_parque' => $temporal]));
$logica->eliminarParqueOrganizacion($primera, ['id_parque' => $temporal]);
comprobar($logica->parquesOrganizacion($primera)['disponibles'] === 5);
rechaza('DATOS_INVALIDOS', fn() => $logica->crearParqueOrganizacion($primera, ['nombre' => ' ']));
rechaza('SIN_PERMISO', fn() => $logica->parquesOrganizacion(['rol' => 'proveedor']));
comprobar(count($logica->parquesOrganizacion($primera)['parques']) === 2);
comprobar($logica->parquesOrganizacion($segunda)['parques'][0]['id_parque'] === $ajeno);
