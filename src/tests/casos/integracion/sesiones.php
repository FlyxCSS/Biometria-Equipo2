<?php
/*
 * Nombre: sesiones.php
 * Descripción: Sesiones: contraseña errónea, token protegido y permisos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

pedir('POST', '/sesiones', ['correo' => $cuentas['trabajador']['correo'], 'contrasena' => 'incorrecta'], '', 401);
$tokens = [];
foreach ($cuentas as $alias => $cuenta) {
    $login = pedir('POST', '/sesiones', ['correo' => $cuenta['correo'], 'contrasena' => $password], '', 200);
    $tokens[$alias] = $login['data']['token'];
    comprobar(strlen($tokens[$alias]) === 64, 'Sesión aleatoria de 256 bits.');
    comprobar(sql('SELECT token_hash FROM SESIONES WHERE token_hash = ?', [hash('sha256', $tokens[$alias])])->fetch() !== false, 'Solo se persiste el hash de sesión.');
}
pedir('GET', '/sesiones/actual', null, '', 401);
pedir('GET', '/sesiones/actual', null, $tokens['trabajador'], 200);
pedir('GET', '/parques/' . $parques[0] . '/mediciones/ultima', null, $tokens['trabajador'], 403);
pedir('GET', '/parques/' . $parques[1] . '/mediciones/ultima', null, $tokens['jefe'], 404);
$vacia = pedir('GET', '/parques/' . $parques[0] . '/mediciones/ultima', null, $tokens['jefe'], 200);
comprobar($vacia['data']['medicion'] === null, 'Parque sin lecturas devuelve null.');
