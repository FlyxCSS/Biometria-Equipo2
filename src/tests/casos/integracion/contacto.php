<?php
/*
 * Nombre: contacto.php
 * Descripción: Formulario de contacto: validación y persistencia.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

// La landing permite solicitar información, pero nunca consultar contactos públicamente.
$solicitud = ['nombre' => 'Persona de prueba', 'correo' => "contacto-$sufijo@example.org",
    'organizacion' => 'Entidad de prueba', 'mensaje' => 'Nos gustaría conocer la propuesta para nuestro parque.'];
$contacto = pedir('POST', '/solicitudes', $solicitud, '', 201);
comprobar(!isset($contacto['data']['correo']), 'La respuesta de contacto no repite datos personales.');
$guardada = sql('SELECT * FROM SOLICITUDES_CONTACTO WHERE correo = ?', [$solicitud['correo']])->fetch();
comprobar($guardada && $guardada['mensaje'] === $solicitud['mensaje'], 'Solicitud pública realmente persistida.');
$corta = $solicitud;
$corta['mensaje'] = 'Hola';
pedir('POST', '/solicitudes', $corta, '', 422);
$extra = $solicitud;
$extra['rol'] = 'proveedor';
pedir('POST', '/solicitudes', $extra, '', 422);
pedir('GET', '/solicitudes', null, '', 405);
comprobar((int)sql('SELECT COUNT(*) FROM SOLICITUDES_CONTACTO WHERE correo = ?', [$solicitud['correo']])->fetchColumn() === 1, 'Los rechazos no añaden solicitudes.');
