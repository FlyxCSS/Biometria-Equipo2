<?php
/*
 * Nombre: datos.php
 * Descripción: Prepara dos organizaciones ficticias sin vaciar la base compartida.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

$sufijo = bin2hex(random_bytes(6));
$ids = [];
foreach (['Primera', 'Segunda'] as $nombre) {
    sql('INSERT INTO ORGANIZACIONES(nombre,llaveros_contratados,email_contacto) VALUES (?,5,?)', [$nombre.' '.$sufijo, $nombre.'-'.$sufijo.'@example.org']);
    $ids[] = (int)$db->lastInsertId();
}
$logica = new LogicaNegocio($db, $config);
$primera = ['rol'=>'organizacion', 'id_organizacion'=>$ids[0]];
$segunda = ['rol'=>'organizacion', 'id_organizacion'=>$ids[1]];
