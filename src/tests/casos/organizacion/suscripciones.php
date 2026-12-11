<?php
/*
 * Nombre: suscripciones.php
 * Descripción: Pago simulado, factura correlativa, renovación anticipada, permisos, PDF y avisos de vencimiento.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 11/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos breves, configuración aislada y diagnóstico por escenario.
 */

sql('UPDATE ORGANIZACIONES SET llaveros_contratados=25 WHERE id_organizacion IN (?,?)', [$primera['id_organizacion'], $segunda['id_organizacion']]);
$tarjeta = ['titular' => 'Ana Prueba', 'numero' => '4242 4242 4242 4242', 'caducidad' => '12/' . substr((string)((int)date('Y') + 2), 2), 'cvc' => '123'];
$hoy = date('Y-m-d');

$estado = $logica->suscripcionOrganizacion($primera);
comprobar($estado['estado'] === 'sin_suscripcion' && $estado['puede_pagar'] && $estado['plan'] === 'Parque', 'Sin pagos, la organización puede contratar.');
comprobar($estado['importe'] === ['base_cent' => 325000, 'iva_cent' => 68250, 'total_cent' => 393250], 'Importe anual del pack con IVA.');

// Solo tarjetas de prueba; el número completo y el CVC no se guardan.
rechazar(fn() => $logica->pagarSuscripcion($primera, ['numero' => '4111 1111 1111 1111'] + $tarjeta), 'DATOS_INVALIDOS', 'numero');
rechazar(fn() => $logica->pagarSuscripcion($primera, ['caducidad' => '01/20'] + $tarjeta), 'DATOS_INVALIDOS', 'caducidad');
rechazar(fn() => $logica->pagarSuscripcion($primera, ['cvc' => '12'] + $tarjeta), 'DATOS_INVALIDOS', 'cvc');
rechaza('PAGO_RECHAZADO', fn() => $logica->pagarSuscripcion($primera, ['numero' => '4000000000000002'] + $tarjeta));
verificar((int)sql('SELECT COUNT(*) FROM SUSCRIPCIONES WHERE id_organizacion=?', [$primera['id_organizacion']])->fetchColumn() === 0, 'Un pago rechazado no crea suscripción.');
verificar(sql("SELECT estado FROM PAGOS WHERE id_organizacion=?", [$primera['id_organizacion']])->fetchColumn() === 'rechazado', 'El intento rechazado queda registrado.');

$pago = $logica->pagarSuscripcion($primera, $tarjeta);
$fin = (new DateTimeImmutable($hoy))->modify('+1 year -1 day')->format('Y-m-d');
comprobar($pago['suscripcion'] === ['periodo' => 'anual', 'inicio' => $hoy, 'vencimiento' => $fin], 'Sin modalidad indicada: un año desde hoy.');
comprobar((bool)preg_match('/^F-' . date('Y') . '-[0-9]{4}$/D', $pago['factura']['numero']) && $pago['recibo']['tarjeta_ultimos4'] === '4242');
$guardado = sql('SELECT * FROM PAGOS WHERE referencia=?', [$pago['recibo']['referencia']])->fetch();
verificar($guardado['tarjeta_ultimos4'] === '4242' && !str_contains(json_encode($guardado), '424242'), 'Solo se guardan los 4 últimos dígitos.');
verificar((bool)sql("SELECT 1 FROM CORREOS_PENDIENTES WHERE asunto LIKE ? AND destinatario=(SELECT email_contacto FROM ORGANIZACIONES WHERE id_organizacion=?)",
    ['%' . $pago['factura']['numero'] . '%', $primera['id_organizacion']])->fetch(), 'Correo de pago con la factura.');

$estado = $logica->suscripcionOrganizacion($primera);
comprobar($estado['estado'] === 'activa' && $estado['pagado_hasta'] === $fin && !$estado['puede_pagar'] && count($estado['facturas']) === 1);
rechaza('RENOVACION_ANTICIPADA', fn() => $logica->pagarSuscripcion($primera, $tarjeta));

// Renovación dentro de los 60 días previos: el nuevo año empieza al día siguiente del vencimiento.
$casiFin = (new DateTimeImmutable($hoy))->modify('+20 days')->format('Y-m-d');
sql('UPDATE SUSCRIPCIONES SET inicio=?, vencimiento=? WHERE id_pago=(SELECT id_pago FROM PAGOS WHERE referencia=?)',
    [(new DateTimeImmutable($casiFin))->modify('-1 year +1 day')->format('Y-m-d'), $casiFin, $pago['recibo']['referencia']]);
comprobar($logica->suscripcionOrganizacion($primera)['estado'] === 'por_vencer');
$renovacion = $logica->pagarSuscripcion($primera, $tarjeta);
comprobar($renovacion['suscripcion']['inicio'] === (new DateTimeImmutable($casiFin))->modify('+1 day')->format('Y-m-d'), 'La renovación no pierde días pagados.');
comprobar((int)substr($renovacion['factura']['numero'], -4) === (int)substr($pago['factura']['numero'], -4) + 1, 'Numeración correlativa.');

// Documentos: la organización solo descarga los suyos; el proveedor, todos.
$pdf = $logica->documentoSuscripcion($primera, $pago['factura']['id_factura'], 'factura');
comprobar(str_starts_with($pdf['pdf'], '%PDF-1.4') && str_ends_with($pdf['pdf'], "%%EOF\n") && $pdf['nombre'] === $pago['factura']['numero'] . '.pdf');
comprobar(str_contains($pdf['pdf'], '3.932,50'), 'La factura muestra el total con IVA.');
comprobar(str_starts_with($logica->documentoSuscripcion($primera, $pago['factura']['id_factura'], 'recibo')['pdf'], '%PDF'));
rechaza('FACTURA_NO_EXISTE', fn() => $logica->documentoSuscripcion($segunda, $pago['factura']['id_factura'], 'factura'));
$proveedor = ['rol' => 'proveedor'];
comprobar(str_starts_with($logica->documentoSuscripcion($proveedor, $pago['factura']['id_factura'], 'factura')['pdf'], '%PDF'));
rechaza('SIN_PERMISO', fn() => $logica->suscripcionesAdmin($primera));
rechaza('SIN_PERMISO', fn() => $logica->pagarSuscripcion($proveedor, $tarjeta));

$admin = $logica->suscripcionesAdmin($proveedor);
$filas = array_column($admin['organizaciones'], null, 'id_organizacion');
comprobar($filas[$primera['id_organizacion']]['estado'] === 'activa' && $filas[$segunda['id_organizacion']]['estado'] === 'sin_suscripcion');
comprobar($filas[$primera['id_organizacion']]['facturado_cent'] === 786500 && $admin['resumen']['ingresos_anio_cent'] >= 786500);

// Avisos: la segunda organización vence dentro de 6 días -> se envía el aviso de 7 días una sola vez.
$segundo = $logica->pagarSuscripcion($segunda, $tarjeta);
$en6 = (new DateTimeImmutable($hoy))->modify('+6 days')->format('Y-m-d');
sql('UPDATE SUSCRIPCIONES SET inicio=?, vencimiento=? WHERE id_pago=(SELECT id_pago FROM PAGOS WHERE referencia=?)',
    [(new DateTimeImmutable($en6))->modify('-1 year +1 day')->format('Y-m-d'), $en6, $segundo['recibo']['referencia']]);
$antes = (int)sql("SELECT COUNT(*) FROM CORREOS_PENDIENTES WHERE asunto LIKE 'SENDA: tu suscripción vence%'")->fetchColumn();
$logica->avisarVencimientos($hoy);
$logica->avisarVencimientos($hoy);
$avisos = sql('SELECT dias FROM AVISOS_SUSCRIPCION a JOIN SUSCRIPCIONES s USING(id_suscripcion) WHERE s.id_organizacion=?', [$segunda['id_organizacion']])->fetchAll(PDO::FETCH_COLUMN);
verificar($avisos == [7], 'Aviso del umbral de 7 días, sin duplicados.');
verificar((int)sql("SELECT COUNT(*) FROM CORREOS_PENDIENTES WHERE asunto LIKE 'SENDA: tu suscripción vence%'")->fetchColumn() >= $antes + 1);
$logica->avisarVencimientos((new DateTimeImmutable($en6))->modify('-1 day')->format('Y-m-d'));
verificar(count(sql('SELECT dias FROM AVISOS_SUSCRIPCION a JOIN SUSCRIPCIONES s USING(id_suscripcion) WHERE s.id_organizacion=?', [$segunda['id_organizacion']])->fetchAll()) === 2, 'El día anterior llega el último aviso.');
// La primera organización ya renovó (cobertura > 30 días): no recibe avisos.
verificar(!sql('SELECT 1 FROM AVISOS_SUSCRIPCION a JOIN SUSCRIPCIONES s USING(id_suscripcion) WHERE s.id_organizacion=?', [$primera['id_organizacion']])->fetch());

// Pago mensual: una décima parte del año, un mes de cobertura, «por vencer» a 7 días y avisos a 7 y 1 días.
sql('INSERT INTO ORGANIZACIONES(nombre,llaveros_contratados,email_contacto) VALUES (?,10,?)', ['Mensual ' . $sufijo, 'mensual-' . $sufijo . '@example.org']);
$mensual = ['rol' => 'organizacion', 'id_organizacion' => (int)$db->lastInsertId()];
$vista = $logica->suscripcionOrganizacion($mensual);
comprobar($vista['importes']['mensual'] === ['base_cent' => 14900, 'iva_cent' => 3129, 'total_cent' => 18029], 'Mensual = año / 10 con IVA.');
rechazar(fn() => $logica->pagarSuscripcion($mensual, ['periodo' => 'semanal'] + $tarjeta), 'DATOS_INVALIDOS', 'periodo');
$mes = $logica->pagarSuscripcion($mensual, ['periodo' => 'mensual'] + $tarjeta);
comprobar($mes['suscripcion']['vencimiento'] === (new DateTimeImmutable($hoy))->modify('+1 month -1 day')->format('Y-m-d'), 'Un mes de cobertura.');
comprobar(str_contains($mes['recibo']['concepto'], 'mensual') && $mes['recibo']['importe_cent'] === 18029);
$vista = $logica->suscripcionOrganizacion($mensual);
comprobar($vista['modalidad'] === 'mensual' && $vista['estado'] === 'activa' && !$vista['puede_pagar'], 'Recién pagado: activa y sin renovar todavía.');
rechaza('RENOVACION_ANTICIPADA', fn() => $logica->pagarSuscripcion($mensual, ['periodo' => 'mensual'] + $tarjeta));
comprobar(str_contains($logica->documentoSuscripcion($mensual, $mes['factura']['id_factura'], 'factura')['pdf'], '1 mes'), 'La factura indica 1 mes.');
$en5 = (new DateTimeImmutable($hoy))->modify('+5 days')->format('Y-m-d');
sql('UPDATE SUSCRIPCIONES SET inicio=?, vencimiento=? WHERE id_pago=(SELECT id_pago FROM PAGOS WHERE referencia=?)',
    [(new DateTimeImmutable($en5))->modify('-1 month +1 day')->format('Y-m-d'), $en5, $mes['recibo']['referencia']]);
$vista = $logica->suscripcionOrganizacion($mensual);
comprobar($vista['estado'] === 'por_vencer' && $vista['puede_pagar']);
$logica->avisarVencimientos($hoy);
verificar(sql('SELECT dias FROM AVISOS_SUSCRIPCION a JOIN SUSCRIPCIONES s USING(id_suscripcion) WHERE s.id_organizacion=?', [$mensual['id_organizacion']])->fetchAll(PDO::FETCH_COLUMN) == [7], 'Aviso mensual de 7 días.');
// Se puede pasar a anual al renovar: el año empieza al día siguiente del último mes pagado.
$anual = $logica->pagarSuscripcion($mensual, ['periodo' => 'anual'] + $tarjeta);
comprobar($anual['suscripcion']['inicio'] === (new DateTimeImmutable($en5))->modify('+1 day')->format('Y-m-d') && $anual['suscripcion']['periodo'] === 'anual');
comprobar($logica->suscripcionOrganizacion($mensual)['modalidad'] === 'anual');
