<?php
/*
 * Nombre: DatosMysql.php
 * Descripción: Prepara fixtures MySQL compartidos y comprueba la integridad de sus asignaciones.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// Cada ejecución crea sus propios registros y no elimina bases ni información anterior.
$sufijo = bin2hex(random_bytes(5));
$password = 'PruebaDeIntegracion-2026';
$hash = password_hash($password, PASSWORD_BCRYPT);
sql('INSERT INTO ORGANIZACIONES (nombre, llaveros_contratados, email_contacto) VALUES (?, 4, ?)', ["Prueba $sufijo", "$sufijo@example.org"]);
$organizacion = (int)$db->lastInsertId();
sql('INSERT INTO ORGANIZACIONES (nombre, llaveros_contratados, email_contacto) VALUES (?, 4, ?)', ["Otra $sufijo", "otra$sufijo@example.org"]);
$otraOrganizacion = (int)$db->lastInsertId();
$parques = [];
foreach ([$organizacion, $otraOrganizacion] as $org) {
    sql('INSERT INTO PARQUES (nombre, id_organizacion, cupo_llaveros) VALUES (?, ?, 2)', ["Parque $sufijo", $org]);
    $parques[] = (int)$db->lastInsertId();
}
$cuentas = [];
foreach ([['jefe', 'jefe_parque', 0], ['trabajador', 'trabajador', 0], ['otro', 'trabajador', 1], ['jefeOtro', 'jefe_parque', 1], ['segundo', 'trabajador', 0]] as [$alias, $rol, $indice]) {
    $correo = "$alias-$sufijo@example.org";
    sql('INSERT INTO USUARIOS (nombre, email, password_hash, id_rol, id_parque, id_organizacion)
        VALUES (?, ?, ?, (SELECT id_rol FROM ROLES WHERE codigo = ?), ?, ?)',
        [$alias, $correo, $hash, $rol, $parques[$indice], $indice === 0 ? $organizacion : $otraOrganizacion]);
    $cuentas[$alias] = ['id' => (int)$db->lastInsertId(), 'correo' => $correo];
}
$ble = 'S-' . random_int(100000, 999999);
while (sql('SELECT id_llavero FROM LLAVEROS WHERE identificador_ble = ?', [$ble])->fetch()) $ble = 'S-' . random_int(100000, 999999);
$bleSegundo = 'S-' . random_int(100000, 999999);
while ($bleSegundo === $ble || sql('SELECT id_llavero FROM LLAVEROS WHERE identificador_ble = ?', [$bleSegundo])->fetch()) $bleSegundo = 'S-' . random_int(100000, 999999);
sql('INSERT INTO LLAVEROS (id_llavero, identificador_ble, id_parque, id_organizacion, id_usuario) VALUES (?, ?, ?, ?, ?)',
    ["LL-$sufijo", $ble, $parques[0], $organizacion, $cuentas['trabajador']['id']]);
sql('INSERT INTO LLAVEROS (id_llavero, identificador_ble, id_parque, id_organizacion, id_usuario) VALUES (?, ?, ?, ?, ?)',
    ["LL2-$sufijo", $bleSegundo, $parques[0], $organizacion, $cuentas['segundo']['id']]);

// Integridad de asignaciones: un usuario no puede recibir dos llaveros ni uno de otro parque.
try {
    sql('INSERT INTO LLAVEROS (id_llavero, identificador_ble, id_parque, id_organizacion, id_usuario) VALUES (?, ?, ?, ?, ?)',
        ["INVALIDO-$sufijo", "INVALIDO-$sufijo", $parques[1], $otraOrganizacion, $cuentas['trabajador']['id']]);
    throw new RuntimeException('Se aceptó una asignación incompatible.');
} catch (PDOException $error) {
    comprobar($error->getCode() === '23000', 'MySQL rechaza asignaciones incompatibles.');
}
