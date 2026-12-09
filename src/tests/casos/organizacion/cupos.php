<?php
/*
 * Nombre: cupos.php
 * Descripción: Distribuye cupos respetando el contrato y los llaveros existentes.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$cupo = fn(int $id, mixed $valor) => $logica->cambiarCupoOrganizacion($primera, ['id_parque' => $id, 'cupo_llaveros' => $valor]);
$cupo($parque, 2);
$cupo($otro, 3);
sql('INSERT INTO LLAVEROS (id_llavero,identificador_ble,id_parque,id_organizacion) VALUES (?,?,?,?)', ['ORG-'.$sufijo, 'ORG-'.$sufijo, $parque, $primera['id_organizacion']]);
rechaza('PARQUE_CON_DATOS', fn() => $logica->eliminarParqueOrganizacion($primera, ['id_parque' => $parque]));
$resumen = $logica->parquesOrganizacion($primera);
comprobar($resumen['contratados'] === 5 && $resumen['distribuidos'] === 5 && $resumen['disponibles'] === 0);
$datosParque = array_column($resumen['parques'], null, 'id_parque')[$parque];
comprobar($datosParque['cupo_llaveros'] === 2 && $datosParque['asignados'] === 1 && $datosParque['disponibles'] === 1);
rechaza('LIMITE_CONTRATADO', fn() => $cupo($otro, 4));
rechaza('CUPO_INFERIOR', fn() => $cupo($parque, 0));
rechaza('PARQUE_NO_DISPONIBLE', fn() => $cupo($ajeno, 1));
foreach ([-1, 1.5, '1', null] as $invalido) rechaza('DATOS_INVALIDOS', fn() => $cupo($otro, $invalido));
