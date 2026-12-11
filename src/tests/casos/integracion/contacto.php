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
// Antispam: la web envía el campo trampa vacío y los segundos en la página. Una persona se guarda;
// un robot (campo trampa relleno o envío en menos de 3 s) recibe la misma respuesta, pero no se guarda.
$persona = $solicitud + ['sitio_web' => '', 'segundos' => 25];
$persona['correo'] = "persona-$sufijo@example.org";
pedir('POST', '/solicitudes', $persona, '', 201);
comprobar((int)sql('SELECT COUNT(*) FROM SOLICITUDES_CONTACTO WHERE correo = ?', [$persona['correo']])->fetchColumn() === 1, 'La solicitud de una persona se guarda.');
foreach ([['sitio_web' => 'https://spam.example', 'segundos' => 25], ['sitio_web' => '', 'segundos' => 1]] as $robot) {
    $spam = array_merge($solicitud, $robot, ['correo' => "robot-$sufijo@example.org"]);
    $respuesta = pedir('POST', '/solicitudes', $spam, '', 201);
    comprobar(($respuesta['data']['mensaje'] ?? '') === ($contacto['data']['mensaje'] ?? '-'), 'El robot recibe la respuesta normal.');
}
comprobar((int)sql('SELECT COUNT(*) FROM SOLICITUDES_CONTACTO WHERE correo = ?', ["robot-$sufijo@example.org"])->fetchColumn() === 0, 'El spam no se guarda.');
