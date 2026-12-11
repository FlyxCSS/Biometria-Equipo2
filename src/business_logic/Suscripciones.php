<?php
/*
 * Nombre: Suscripciones.php
 * Descripción: Suscripción anual o mensual de cada organización: estado, pasarela de pago simulada, facturas, recibos y avisos de vencimiento.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 11/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Cobro anual o mensual del pack contratado con tarjetas de prueba, factura automática descargable y aviso por correo.
 */

require_once __DIR__ . '/DocumentoPdf.php';

trait Suscripciones {
    /** Precio anual sin IVA, en céntimos, de cada pack (igual que en la web pública). */
    private const PRECIO_PACK = [10 => 149000, 25 => 325000, 50 => 575000];
    private const NOMBRE_PACK = [10 => 'Piloto', 25 => 'Parque', 50 => 'Red'];
    private const IVA = 21;
    /**
     * Modalidades de pago. La mensual cuesta la décima parte del año (el pago anual ahorra dos meses).
     * Por periodo: duración, días antes del vencimiento en que pasa a «por vencer», avisos por correo y
     * antelación máxima para renovar (evita pagar dos veces el mismo periodo).
     */
    private const PERIODOS = [
        'anual' => ['duracion' => '+1 year', 'divisor' => 1, 'por_vencer' => 30, 'avisos' => [30, 7, 1], 'renovacion' => 60, 'nombre' => 'anual', 'unidad' => '1 año'],
        'mensual' => ['duracion' => '+1 month', 'divisor' => 10, 'por_vencer' => 7, 'avisos' => [7, 1], 'renovacion' => 7, 'nombre' => 'mensual', 'unidad' => '1 mes'],
    ];
    /**
     * Tarjetas de prueba de la pasarela simulada: nunca se cobra nada real.
     * Cualquier otro número se rechaza para que nadie introduzca una tarjeta de verdad.
     */
    private const TARJETAS_PRUEBA = [
        '4242424242424242' => 'aprobado', '5555555555554444' => 'aprobado', '4000000000000002' => 'rechazado',
    ];

    /** --------------------
     * Diseño lógico: ?string $vencimiento, string $hoy, string $periodo --> estadoSuscripcion() --> array.
     * Entrada: fin de la cobertura pagada (Y-m-d) o null, fecha de hoy y modalidad del último periodo.
     * Salida: ['estado' => activa|por_vencer|caducada|sin_suscripcion, 'dias_restantes' => int|null].
     * Descripción: Por vencer = quedan 30 días o menos (7 si se paga por meses); el día del vencimiento todavía está cubierto.
     * -------------------- */
    private function estadoSuscripcion(?string $vencimiento, string $hoy, string $periodo = 'anual'): array {
        if ($vencimiento === null) return ['estado' => 'sin_suscripcion', 'dias_restantes' => null];
        $dias = (int)(new DateTimeImmutable($hoy))->diff(new DateTimeImmutable($vencimiento))->format('%r%a');
        $umbral = self::PERIODOS[$periodo]['por_vencer'] ?? 30;
        return ['estado' => $dias < 0 ? 'caducada' : ($dias <= $umbral ? 'por_vencer' : 'activa'), 'dias_restantes' => $dias];
    }

    /** --------------------
     * Diseño lógico: int $pack, string $periodo --> importesPack() --> array.
     * Entrada: pack de 10, 25 o 50 llaveros y modalidad (anual|mensual).
     * Salida: base, IVA y total en céntimos.
     * Descripción: Calcula el importe del periodo con IVA.
     * -------------------- */
    private function importesPack(int $pack, string $periodo = 'anual'): array {
        $anual = self::PRECIO_PACK[$pack] ?? throw new ErrorDominio('PACK_NO_DISPONIBLE', 'El pack contratado no tiene tarifa. Contacta con el proveedor.');
        $base = intdiv($anual, self::PERIODOS[$periodo]['divisor']);
        $iva = intdiv($base * self::IVA + 50, 100);
        return ['base_cent' => $base, 'iva_cent' => $iva, 'total_cent' => $base + $iva];
    }

    /** --------------------
     * Diseño lógico: int $org, string $hoy --> coberturaOrganizacion() --> array.
     * Entrada: organización y fecha de hoy.
     * Salida: periodo en curso (o último), fin de la cobertura pagada y estado.
     * Descripción: Las renovaciones empiezan al día siguiente del vencimiento anterior: el máximo vencimiento es el fin de la cobertura.
     * -------------------- */
    private function coberturaOrganizacion(int $org, string $hoy): array {
        $ultima = $this->ultimaSuscripcion($org);
        $actual = $this->consulta('SELECT id_suscripcion, pack, periodo, inicio, vencimiento FROM SUSCRIPCIONES WHERE id_organizacion=? AND inicio<=?
            ORDER BY vencimiento DESC LIMIT 1', [$org, $hoy])->fetch() ?: null;
        return ['periodo_inicio' => $actual['inicio'] ?? null, 'periodo_fin' => $actual['vencimiento'] ?? null,
            'modalidad' => $ultima['periodo'] ?? null, 'pagado_hasta' => $ultima['vencimiento'] ?? null]
            + $this->estadoSuscripcion($ultima['vencimiento'] ?? null, $hoy, $ultima['periodo'] ?? 'anual');
    }

    /** --------------------
     * Diseño lógico: int $org, bool $bloquear --> ultimaSuscripcion() --> ?array.
     * Entrada: organización y si se bloquea la fila (dentro de una transacción).
     * Salida: el periodo pagado que vence más tarde (fin de la cobertura) o null.
     * Descripción: Su vencimiento es el fin de la cobertura y su modalidad decide avisos y renovación.
     * -------------------- */
    private function ultimaSuscripcion(int $org, bool $bloquear = false): ?array {
        return $this->consulta('SELECT id_suscripcion, periodo, vencimiento FROM SUSCRIPCIONES WHERE id_organizacion=?
            ORDER BY vencimiento DESC, id_suscripcion DESC LIMIT 1' . ($bloquear ? ' FOR UPDATE' : ''), [$org])->fetch() ?: null;
    }

    /** --------------------
     * Diseño lógico: int $org --> facturasDe() --> array.
     * Entrada: organización (0 = todas, solo proveedor).
     * Salida: facturas con su pago y periodo, de la más reciente a la más antigua.
     * Descripción: Lista para las tablas de los paneles.
     * -------------------- */
    private function facturasDe(int $org): array {
        $filas = $this->consulta('SELECT f.id_factura, f.numero, f.id_organizacion, f.cliente_nombre AS organizacion, f.emitida, f.vence,
                f.concepto, f.base_cent, f.iva_cent, f.total_cent, s.periodo, s.inicio, s.vencimiento, p.referencia, p.tarjeta_ultimos4, p.creado_en AS pagado_en
            FROM FACTURAS f JOIN SUSCRIPCIONES s USING(id_suscripcion) JOIN PAGOS p ON p.id_pago=s.id_pago'
            . ($org > 0 ? ' WHERE f.id_organizacion=?' : '') . ' ORDER BY f.emitida DESC, f.id_factura DESC LIMIT 500', $org > 0 ? [$org] : [])->fetchAll();
        foreach ($filas as &$f) foreach (['id_factura', 'id_organizacion', 'base_cent', 'iva_cent', 'total_cent'] as $c) $f[$c] = (int)$f[$c];
        return $filas;
    }

    /** --------------------
     * Diseño lógico: array $usuario --> suscripcionOrganizacion() --> array.
     * Entrada: responsable de organización autenticado.
     * Salida: pack, precio, estado, fechas, facturas e intentos de pago.
     * Descripción: Vista de la organización para consultar, pagar o renovar su suscripción (anual o mensual).
     * -------------------- */
    public function suscripcionOrganizacion(array $usuario): array {
        $org = $this->idOrganizacionDelResponsable($usuario);
        $hoy = date('Y-m-d');
        $fila = $this->consulta('SELECT nombre, email_contacto, llaveros_contratados FROM ORGANIZACIONES WHERE id_organizacion=?', [$org])->fetch();
        if (!$fila) throw new ErrorDominio('ORGANIZACION_NO_EXISTE', 'La organización no está disponible.');
        $pack = (int)$fila['llaveros_contratados'];
        $cobertura = $this->coberturaOrganizacion($org, $hoy);
        $antelacion = self::PERIODOS[$cobertura['modalidad'] ?? 'anual']['renovacion'];
        $renovable = $cobertura['dias_restantes'] === null || $cobertura['dias_restantes'] <= $antelacion;
        $pagos = $this->consulta('SELECT referencia, importe_cent, tarjeta_ultimos4, estado, creado_en FROM PAGOS WHERE id_organizacion=? ORDER BY id_pago DESC LIMIT 50', [$org])->fetchAll();
        foreach ($pagos as &$p) $p['importe_cent'] = (int)$p['importe_cent'];
        unset($p);
        $conTarifa = isset(self::PRECIO_PACK[$pack]);
        return ['organizacion' => $fila['nombre'], 'correo' => $fila['email_contacto'], 'pack' => $pack,
            'plan' => self::NOMBRE_PACK[$pack] ?? null, 'importe' => $conTarifa ? $this->importesPack($pack) : null,
            'importes' => $conTarifa ? ['anual' => $this->importesPack($pack, 'anual'), 'mensual' => $this->importesPack($pack, 'mensual')] : null,
            'puede_pagar' => $conTarifa && $renovable,
            'renovable_desde' => $cobertura['pagado_hasta'] && !$renovable
                ? (new DateTimeImmutable($cobertura['pagado_hasta']))->modify("-$antelacion days")->format('Y-m-d') : null,
            'facturas' => $this->facturasDe($org), 'pagos' => $pagos] + $cobertura;
    }

    /** --------------------
     * Diseño lógico: array $datos --> validarTarjetaPrueba() --> array.
     * Entrada: titular, numero, caducidad (MM/AA) y cvc.
     * Salida: ['titular', 'ultimos4', 'resultado' => aprobado|rechazado].
     * Descripción: Pasarela simulada: solo acepta tarjetas de prueba; el número completo y el CVC nunca se guardan.
     * -------------------- */
    private function validarTarjetaPrueba(array $datos): array {
        $campos = [];
        $titular = is_string($datos['titular'] ?? null) ? trim($datos['titular']) : '';
        if (mb_strlen($titular, 'UTF-8') < 2 || mb_strlen($titular, 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/u', $titular)) $campos['titular'] = 'Escribe el nombre que aparece en la tarjeta.';
        $numero = is_string($datos['numero'] ?? null) ? preg_replace('/[\s-]+/', '', $datos['numero']) : '';
        if (!isset(self::TARJETAS_PRUEBA[$numero])) $campos['numero'] = 'Pasarela simulada: usa una tarjeta de prueba, por ejemplo 4242 4242 4242 4242.';
        $caducidad = is_string($datos['caducidad'] ?? null) ? trim($datos['caducidad']) : '';
        if (!preg_match('~^(0[1-9]|1[0-2])\s*/\s*([0-9]{2})$~D', $caducidad, $m) || sprintf('20%s-%s', $m[2], $m[1]) < date('Y-m')) $campos['caducidad'] = 'Indica una fecha de caducidad futura (MM/AA).';
        if (!is_string($datos['cvc'] ?? null) || !preg_match('/^[0-9]{3,4}$/D', $datos['cvc'])) $campos['cvc'] = 'El CVC tiene 3 o 4 cifras.';
        if ($campos) throw new ErrorDominio('DATOS_INVALIDOS', 'Revisa los datos de la tarjeta.', $campos);
        return ['titular' => $titular, 'ultimos4' => substr($numero, -4), 'resultado' => self::TARJETAS_PRUEBA[$numero]];
    }

    /** --------------------
     * Diseño lógico: array $usuario, array $datos --> pagarSuscripcion() --> array.
     * Entrada: responsable de organización, modalidad (periodo: anual|mensual, por defecto anual) y datos de la tarjeta de prueba.
     * Salida: recibo, factura y nuevo periodo de la suscripción.
     * Descripción: Cobra un año o un mes del pack contratado. Si la suscripción sigue vigente, el nuevo periodo empieza al día siguiente del vencimiento.
     * -------------------- */
    public function pagarSuscripcion(array $usuario, array $datos): array {
        $org = $this->idOrganizacionDelResponsable($usuario);
        $periodo = $datos['periodo'] ?? 'anual';
        if (!is_string($periodo) || !isset(self::PERIODOS[$periodo])) throw new ErrorDominio('DATOS_INVALIDOS', 'Elige pago anual o mensual.', ['periodo' => 'Elige pago anual o mensual.']);
        $modo = self::PERIODOS[$periodo];
        $tarjeta = $this->validarTarjetaPrueba($datos);
        $hoy = date('Y-m-d');
        $this->db->beginTransaction();
        try {
            // Serializa la numeración correlativa de facturas entre organizaciones.
            $this->consulta("SELECT id_rol FROM ROLES WHERE codigo='proveedor' FOR UPDATE")->fetch();
            $fila = $this->consulta('SELECT nombre, email_contacto, llaveros_contratados FROM ORGANIZACIONES WHERE id_organizacion=? FOR UPDATE', [$org])->fetch();
            if (!$fila) throw new ErrorDominio('ORGANIZACION_NO_EXISTE', 'La organización no está disponible.');
            $pack = (int)$fila['llaveros_contratados'];
            $importe = $this->importesPack($pack, $periodo);
            $ultima = $this->ultimaSuscripcion($org, true);
            $hasta = $ultima['vencimiento'] ?? null;
            $estado = $this->estadoSuscripcion($hasta, $hoy, $ultima['periodo'] ?? 'anual');
            $antelacion = self::PERIODOS[$ultima['periodo'] ?? 'anual']['renovacion'];
            if ($estado['dias_restantes'] !== null && $estado['dias_restantes'] > $antelacion) {
                throw new ErrorDominio('RENOVACION_ANTICIPADA', "Tu suscripción ya está pagada. Podrás renovarla en los $antelacion días previos al vencimiento.");
            }
            $referencia = 'PAY-' . strtoupper(bin2hex(random_bytes(6)));
            $this->consulta('INSERT INTO PAGOS(id_organizacion, referencia, pack, importe_cent, tarjeta_ultimos4, titular, estado) VALUES (?,?,?,?,?,?,?)',
                [$org, $referencia, $pack, $importe['total_cent'], $tarjeta['ultimos4'], $tarjeta['titular'], $tarjeta['resultado']]);
            $idPago = (int)$this->db->lastInsertId();
            if ($tarjeta['resultado'] !== 'aprobado') {
                $this->db->commit();
                throw new ErrorDominio('PAGO_RECHAZADO', 'El banco ha rechazado el pago (tarjeta de prueba sin fondos). No se ha cobrado nada.');
            }
            $inicio = $estado['estado'] === 'caducada' || $hasta === null ? $hoy : (new DateTimeImmutable($hasta))->modify('+1 day')->format('Y-m-d');
            $fin = (new DateTimeImmutable($inicio))->modify($modo['duracion'] . ' -1 day')->format('Y-m-d');
            $this->consulta('INSERT INTO SUSCRIPCIONES(id_organizacion, id_pago, pack, periodo, inicio, vencimiento) VALUES (?,?,?,?,?,?)', [$org, $idPago, $pack, $periodo, $inicio, $fin]);
            $idSuscripcion = (int)$this->db->lastInsertId();
            $anio = substr($hoy, 0, 4);
            $ultimo = (int)$this->consulta("SELECT COALESCE(MAX(CAST(SUBSTRING(numero, 8) AS UNSIGNED)), 0) FROM FACTURAS WHERE numero LIKE ?", ["F-$anio-%"])->fetchColumn();
            $numero = sprintf('F-%s-%04d', $anio, $ultimo + 1);
            $concepto = sprintf('Suscripción %s SENDA · pack %s (%d llaveros)', $modo['nombre'], self::NOMBRE_PACK[$pack], $pack);
            $this->consulta('INSERT INTO FACTURAS(numero, id_organizacion, id_suscripcion, emitida, vence, cliente_nombre, cliente_correo, concepto, base_cent, iva_cent, total_cent)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)', [$numero, $org, $idSuscripcion, $hoy, $fin, $fila['nombre'], $fila['email_contacto'], $concepto,
                $importe['base_cent'], $importe['iva_cent'], $importe['total_cent']]);
            $idFactura = (int)$this->db->lastInsertId();
            $panel = rtrim((string)($this->config['app_url'] ?? ''), '/') . '/panel/organizacion/suscripcion';
            $this->consulta('INSERT INTO CORREOS_PENDIENTES (destinatario, asunto, cuerpo) VALUES (?, ?, ?)', [$fila['email_contacto'],
                "SENDA: pago recibido · factura $numero",
                "Hemos recibido el pago de la suscripción {$modo['nombre']} de {$fila['nombre']}.\n\n"
                . "Concepto: $concepto\nImporte: " . $this->euros($importe['total_cent']) . " (IVA incluido)\nTarjeta: ···· {$tarjeta['ultimos4']}\nReferencia: $referencia\n"
                . 'Periodo: del ' . $this->fechaEs($inicio) . ' al ' . $this->fechaEs($fin) . "\n\n"
                . "Puedes descargar la factura y el recibo desde el panel:\n$panel\n\nPago realizado en la pasarela simulada del proyecto: no se ha cobrado dinero real."]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        return ['mensaje' => 'Pago aprobado. Ya tienes disponible la factura.', 'recibo' => ['referencia' => $referencia,
            'importe_cent' => $importe['total_cent'], 'tarjeta_ultimos4' => $tarjeta['ultimos4'], 'fecha' => date('Y-m-d H:i'), 'concepto' => $concepto],
            'factura' => ['id_factura' => $idFactura, 'numero' => $numero], 'suscripcion' => ['periodo' => $periodo, 'inicio' => $inicio, 'vencimiento' => $fin]];
    }

    /** --------------------
     * Diseño lógico: array $usuario --> suscripcionesAdmin() --> array.
     * Entrada: proveedor autenticado.
     * Salida: estado de cada organización, métricas y todas las facturas.
     * Descripción: Gestión de cobros: qué suscripciones están activas, cuáles vencen pronto y cuáles han caducado.
     * -------------------- */
    public function suscripcionesAdmin(array $usuario): array {
        $this->exigirRol($usuario, 'proveedor');
        $hoy = date('Y-m-d');
        $orgs = $this->consulta('SELECT o.id_organizacion, o.nombre, o.email_contacto, o.llaveros_contratados AS pack,
                (SELECT MAX(s.vencimiento) FROM SUSCRIPCIONES s WHERE s.id_organizacion=o.id_organizacion) AS pagado_hasta,
                (SELECT s.periodo FROM SUSCRIPCIONES s WHERE s.id_organizacion=o.id_organizacion ORDER BY s.vencimiento DESC, s.id_suscripcion DESC LIMIT 1) AS modalidad,
                (SELECT MIN(s.inicio) FROM SUSCRIPCIONES s WHERE s.id_organizacion=o.id_organizacion) AS cliente_desde,
                (SELECT COALESCE(SUM(f.total_cent),0) FROM FACTURAS f WHERE f.id_organizacion=o.id_organizacion) AS facturado_cent
            FROM ORGANIZACIONES o ORDER BY o.nombre, o.id_organizacion')->fetchAll();
        $resumen = ['activas' => 0, 'por_vencer' => 0, 'caducadas' => 0, 'sin_suscripcion' => 0,
            'ingresos_anio_cent' => (int)$this->consulta('SELECT COALESCE(SUM(total_cent),0) FROM FACTURAS WHERE YEAR(emitida)=YEAR(?)', [$hoy])->fetchColumn()];
        foreach ($orgs as &$o) {
            foreach (['id_organizacion', 'pack', 'facturado_cent'] as $c) $o[$c] = (int)$o[$c];
            $o += $this->estadoSuscripcion($o['pagado_hasta'], $hoy, $o['modalidad'] ?? 'anual');
            $o['plan'] = self::NOMBRE_PACK[$o['pack']] ?? null;
            $resumen[['activa' => 'activas', 'por_vencer' => 'por_vencer', 'caducada' => 'caducadas', 'sin_suscripcion' => 'sin_suscripcion'][$o['estado']]]++;
        }
        unset($o);
        return ['organizaciones' => $orgs, 'resumen' => $resumen, 'facturas' => $this->facturasDe(0)];
    }

    /** --------------------
     * Diseño lógico: array $usuario, int $idFactura, string $tipo --> documentoSuscripcion() --> array.
     * Entrada: usuario (proveedor u organización propietaria), factura y tipo (factura|recibo).
     * Salida: ['nombre' => archivo.pdf, 'pdf' => bytes].
     * Descripción: Genera al momento la factura o el recibo de pago en PDF.
     * -------------------- */
    public function documentoSuscripcion(array $usuario, int $idFactura, string $tipo): array {
        if (!in_array($tipo, ['factura', 'recibo'], true)) throw new ErrorDominio('DATOS_INVALIDOS', 'Documento no válido.');
        $org = $usuario['rol'] === 'proveedor' ? 0 : $this->idOrganizacionDelResponsable($usuario);
        $f = $this->consulta('SELECT f.*, s.periodo, s.inicio, s.vencimiento, s.pack, p.referencia, p.tarjeta_ultimos4, p.titular, p.creado_en AS pagado_en
            FROM FACTURAS f JOIN SUSCRIPCIONES s USING(id_suscripcion) JOIN PAGOS p ON p.id_pago=s.id_pago WHERE f.id_factura=?', [$idFactura])->fetch();
        if (!$f || ($org > 0 && (int)$f['id_organizacion'] !== $org)) throw new ErrorDominio('FACTURA_NO_EXISTE', 'La factura no está disponible.');
        $pdf = $tipo === 'factura' ? $this->pdfFactura($f) : $this->pdfRecibo($f);
        return ['nombre' => ($tipo === 'factura' ? $f['numero'] : 'recibo-' . $f['referencia']) . '.pdf', 'pdf' => $pdf];
    }

    /** --------------------
     * Diseño lógico: ?string $hoy --> avisarVencimientos() --> int.
     * Entrada: fecha de referencia (por defecto, hoy).
     * Salida: número de avisos encolados.
     * Descripción: Tarea diaria. Avisa a 30, 7 y 1 días del vencimiento (7 y 1 si se paga por meses); si un día no se ejecutó, envía el umbral pendiente más próximo y nunca repite.
     * -------------------- */
    public function avisarVencimientos(?string $hoy = null): int {
        $hoy ??= date('Y-m-d');
        $filas = $this->consulta('SELECT s.id_suscripcion, s.vencimiento, s.pack, s.periodo, o.nombre, o.email_contacto FROM SUSCRIPCIONES s
            JOIN ORGANIZACIONES o USING(id_organizacion)
            WHERE s.vencimiento = (SELECT MAX(x.vencimiento) FROM SUSCRIPCIONES x WHERE x.id_organizacion=s.id_organizacion)
              AND s.vencimiento BETWEEN ? AND ? + INTERVAL ' . max(self::PERIODOS['anual']['avisos']) . ' DAY', [$hoy, $hoy])->fetchAll();
        $panel = rtrim((string)($this->config['app_url'] ?? ''), '/') . '/panel/organizacion/suscripcion';
        $enviados = 0;
        foreach ($filas as $s) {
            $modo = self::PERIODOS[$s['periodo']] ?? self::PERIODOS['anual'];
            $dias = $this->estadoSuscripcion($s['vencimiento'], $hoy)['dias_restantes'];
            $pendientes = array_filter($modo['avisos'], fn(int $u) => $u >= $dias);
            if (!$pendientes) continue;
            $umbral = min($pendientes);
            $this->db->beginTransaction();
            try {
                $nuevo = $this->consulta('INSERT IGNORE INTO AVISOS_SUSCRIPCION(id_suscripcion, dias) VALUES (?, ?)', [$s['id_suscripcion'], $umbral])->rowCount() === 1;
                if ($nuevo) {
                    $cuando = $dias === 0 ? 'hoy' : ($dias === 1 ? 'mañana' : "dentro de $dias días");
                    $this->consulta('INSERT INTO CORREOS_PENDIENTES (destinatario, asunto, cuerpo) VALUES (?, ?, ?)', [$s['email_contacto'],
                        'SENDA: tu suscripción vence ' . $cuando,
                        "La suscripción {$modo['nombre']} de {$s['nombre']} (pack " . (self::NOMBRE_PACK[(int)$s['pack']] ?? (int)$s['pack']) . ", {$s['pack']} llaveros) vence el "
                        . $this->fechaEs($s['vencimiento']) . " ($cuando).\n\nCuando caduque, el panel y la app seguirán guardando los datos, pero conviene renovarla antes para no interrumpir el servicio.\n\n"
                        . "Puedes renovarla y descargar la factura desde el panel:\n$panel"]);
                    $enviados++;
                }
                $this->db->commit();
            } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
        }
        return $enviados;
    }

    /** Importe en céntimos --> «1.802,90 €». */
    private function euros(int $centimos): string {
        return number_format($centimos / 100, 2, ',', '.') . ' €';
    }

    /** Fecha Y-m-d --> «dd/mm/aaaa». */
    private function fechaEs(string $fecha): string {
        return (new DateTimeImmutable(substr($fecha, 0, 10)))->format('d/m/Y');
    }

    /** --------------------
     * Diseño lógico: DocumentoPdf $pdf, string $titulo, array $f --> cabeceraPdf() --> Ninguna.
     * Entrada: documento, título y datos de la factura.
     * Salida: Ninguna (sin retorno).
     * Descripción: Banda superior con emisor, título y aviso de entorno de demostración.
     * -------------------- */
    private function cabeceraPdf(DocumentoPdf $pdf, string $titulo, string $numero): void {
        $verde = [0.11, 0.24, 0.18];
        $pdf->rectangulo(0, 0, DocumentoPdf::ANCHO, 110, $verde);
        $pdf->texto(50, 52, 'OZORA · SENDA', 22, true, [1, 1, 1]);
        $pdf->texto(50, 74, 'Monitorización de ozono en espacios naturales', 10, false, [0.82, 0.9, 0.85]);
        $pdf->texto(545, 52, $titulo, 20, true, [1, 1, 1], 'derecha');
        $pdf->texto(545, 74, $numero, 11, false, [0.82, 0.9, 0.85], 'derecha');
        $pdf->texto(50, 140, 'Emisor', 9, true, [0.4, 0.45, 0.42]);
        $pdf->texto(50, 156, 'OZORA · Proyecto SENDA (Equipo 2, UPV)', 10);
        $pdf->texto(50, 170, 'Campus de Gandia · 46730 Gandia (Valencia)', 10);
        $pdf->texto(50, 184, 'NIF: B00000000 (ficticio, uso académico)', 10);
    }

    /** --------------------
     * Diseño lógico: array $f --> pdfFactura() --> string.
     * Entrada: fila de factura con periodo y pago.
     * Salida: bytes del PDF.
     * Descripción: Factura con cliente, concepto, periodo, base, IVA, total y datos del pago.
     * -------------------- */
    private function pdfFactura(array $f): string {
        $pdf = new DocumentoPdf();
        $gris = [0.4, 0.45, 0.42];
        $this->cabeceraPdf($pdf, 'FACTURA', 'Nº ' . $f['numero']);
        $pdf->texto(320, 140, 'Cliente', 9, true, $gris);
        $pdf->texto(320, 156, $f['cliente_nombre'], 10, true);
        $pdf->texto(320, 170, $f['cliente_correo'], 10);
        $pdf->texto(50, 222, 'Fecha de emisión', 9, true, $gris);
        $pdf->texto(50, 238, $this->fechaEs($f['emitida']), 11);
        $pdf->texto(200, 222, 'Periodo facturado', 9, true, $gris);
        $pdf->texto(200, 238, $this->fechaEs($f['inicio']) . ' – ' . $this->fechaEs($f['vencimiento']), 11);
        $pdf->texto(400, 222, 'Vence la suscripción', 9, true, $gris);
        $pdf->texto(400, 238, $this->fechaEs($f['vence']), 11, true);
        $pdf->rectangulo(50, 270, 495, 26, [0.93, 0.95, 0.93]);
        $pdf->texto(60, 287, 'Concepto', 9, true, $gris);
        $pdf->texto(390, 287, 'Cantidad', 9, true, $gris);
        $pdf->texto(535, 287, 'Importe', 9, true, $gris, 'derecha');
        $pdf->texto(60, 318, $f['concepto'], 10);
        $unidad = (self::PERIODOS[$f['periodo']] ?? self::PERIODOS['anual'])['unidad'];
        $pdf->texto(60, 333, 'Llaveros SENDA REV07, app Android y panel web durante ' . str_replace('1 ', 'un ', $unidad) . '.', 9, false, $gris);
        $pdf->texto(390, 318, $unidad, 10);
        $pdf->texto(535, 318, $this->euros((int)$f['base_cent']), 10, false, [0.13, 0.17, 0.15], 'derecha');
        $pdf->linea(50, 350, 545, 350);
        $pdf->texto(420, 374, 'Base imponible', 10, false, $gris, 'derecha');
        $pdf->texto(535, 374, $this->euros((int)$f['base_cent']), 10, false, [0.13, 0.17, 0.15], 'derecha');
        $pdf->texto(420, 392, 'IVA (' . self::IVA . ' %)', 10, false, $gris, 'derecha');
        $pdf->texto(535, 392, $this->euros((int)$f['iva_cent']), 10, false, [0.13, 0.17, 0.15], 'derecha');
        $pdf->rectangulo(300, 404, 245, 30, [0.11, 0.24, 0.18]);
        $pdf->texto(420, 424, 'Total', 12, true, [1, 1, 1], 'derecha');
        $pdf->texto(535, 424, $this->euros((int)$f['total_cent']), 12, true, [1, 1, 1], 'derecha');
        $pdf->texto(50, 474, 'Forma de pago', 9, true, $gris);
        $pdf->texto(50, 490, 'Tarjeta ···· ' . $f['tarjeta_ultimos4'] . ' · referencia ' . $f['referencia'] . ' · pagado el ' . $this->fechaEs($f['pagado_en']), 10);
        $pdf->texto(50, 506, 'Estado: PAGADA', 10, true, [0.12, 0.5, 0.28]);
        $pdf->linea(50, 770, 545, 770);
        $pdf->texto(50, 788, 'Documento generado automáticamente en el entorno de demostración de SENDA. Pago realizado en una pasarela', 8, false, $gris);
        $pdf->texto(50, 800, 'simulada con tarjeta de prueba: no tiene validez fiscal ni se ha cobrado dinero real.', 8, false, $gris);
        return $pdf->generar();
    }

    /** --------------------
     * Diseño lógico: array $f --> pdfRecibo() --> string.
     * Entrada: fila de factura con su pago.
     * Salida: bytes del PDF.
     * Descripción: Justificante del cobro con referencia, tarjeta enmascarada, importe y factura asociada.
     * -------------------- */
    private function pdfRecibo(array $f): string {
        $pdf = new DocumentoPdf();
        $gris = [0.4, 0.45, 0.42];
        $this->cabeceraPdf($pdf, 'RECIBO', $f['referencia']);
        $pdf->texto(320, 140, 'Pagado por', 9, true, $gris);
        $pdf->texto(320, 156, $f['cliente_nombre'], 10, true);
        $pdf->texto(320, 170, 'Titular: ' . $f['titular'], 10);
        $pdf->rectangulo(50, 215, 495, 70, [0.93, 0.95, 0.93]);
        $pdf->texto(70, 243, 'Importe cobrado', 10, false, $gris);
        $pdf->texto(70, 270, $this->euros((int)$f['total_cent']), 22, true, [0.11, 0.24, 0.18]);
        $pdf->texto(525, 258, 'PAGO APROBADO', 13, true, [0.12, 0.5, 0.28], 'derecha');
        $filas = [['Fecha del pago', $this->fechaEs($f['pagado_en']) . ' ' . substr((string)$f['pagado_en'], 11, 5)],
            ['Método', 'Tarjeta ···· ' . $f['tarjeta_ultimos4'] . ' (pasarela simulada)'], ['Referencia', $f['referencia']],
            ['Concepto', $f['concepto']], ['Periodo', $this->fechaEs($f['inicio']) . ' – ' . $this->fechaEs($f['vencimiento'])],
            ['Factura asociada', $f['numero']]];
        foreach ($filas as $i => [$etiqueta, $valor]) {
            $y = 322 + $i * 26;
            $pdf->texto(50, $y, $etiqueta, 10, true, $gris);
            $pdf->texto(180, $y, $valor, 10);
            $pdf->linea(50, $y + 9, 545, $y + 9);
        }
        $pdf->linea(50, 770, 545, 770);
        $pdf->texto(50, 788, 'Recibo generado en el entorno de demostración de SENDA. Pasarela simulada con tarjeta de prueba:', 8, false, $gris);
        $pdf->texto(50, 800, 'no se ha cobrado dinero real.', 8, false, $gris);
        return $pdf->generar();
    }
}
