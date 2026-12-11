<?php
/*
 * Nombre: limites.php
 * Descripción: Límite de intentos por cuenta.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// Forzar el límite de una cuenta ficticia desde la IP de esta tanda: el inicio de sesión cuenta por cuenta e IP.
global $ipPruebas;
$clave = hash('sha256', '/api/v1/sesiones:cuenta:limite-' . $sufijo . '@example.org|' . $ipPruebas);
sql('INSERT INTO LIMITES (clave, ventana, intentos) VALUES (?, UTC_TIMESTAMP(), 10)', [$clave]);
pedir('POST', '/sesiones', ['correo' => "limite-$sufijo@example.org", 'contrasena' => $password], '', 429);
// Desde otro equipo la misma cuenta sigue disponible: nadie puede bloquear una cuenta ajena.
$ipOriginal = $ipPruebas;
$ipPruebas = '127.65.' . random_int(1, 254) . '.' . random_int(1, 254);
try {
    $respuesta = pedir('POST', '/sesiones', ['correo' => "limite-$sufijo@example.org", 'contrasena' => $password], '', 401);
    comprobar(($respuesta['error']['codigo'] ?? '') === 'CREDENCIALES_INVALIDAS', 'El acceso fallido debe dar un mensaje único');
} finally {
    $ipPruebas = $ipOriginal;
}
