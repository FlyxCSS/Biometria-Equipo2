<?php
/*
 * Nombre: limites.php
 * Descripción: Límite de intentos por cuenta.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// Forzar el límite de una cuenta ficticia, sin bloquear otras ejecuciones por IP.
$clave = hash('sha256', '/api/v1/sesiones:cuenta:limite-' . $sufijo . '@example.org');
sql('INSERT INTO LIMITES (clave, ventana, intentos) VALUES (?, UTC_TIMESTAMP(), 10)', [$clave]);
pedir('POST', '/sesiones', ['correo' => "limite-$sufijo@example.org", 'contrasena' => $password], '', 429);
