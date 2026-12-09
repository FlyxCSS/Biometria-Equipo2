<?php
/*
 * Nombre: revocacion.php
 * Descripción: Cierre, caducidad y organización desactivada.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

sql('UPDATE SESIONES SET expira_en = UTC_TIMESTAMP() - INTERVAL 1 SECOND WHERE token_hash = ?', [hash('sha256', $tokens['segundo'])]);
pedir('GET', '/sesiones/actual', null, $tokens['segundo'], 401);
pedir('DELETE', '/sesiones/actual', null, $tokens['jefe'], 200);
pedir('GET', '/sesiones/actual', null, $tokens['jefe'], 401);
pedir('PUT', '/mediciones', null, '', 405);
pedir('GET', '/no-existe', null, '', 404);

sql('UPDATE ORGANIZACIONES SET estado = ? WHERE id_organizacion = ?', ['inactivo', $otraOrganizacion]);
pedir('GET', '/sesiones/actual', null, $tokens['jefeOtro'], 401);
pedir('POST', '/sesiones', ['correo' => $cuentas['jefeOtro']['correo'], 'contrasena' => $password], '', 403);
