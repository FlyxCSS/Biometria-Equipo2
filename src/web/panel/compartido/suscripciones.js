/*
 * Nombre: suscripciones.js
 * Descripción: Suscripción anual en los paneles: estado y pago (organización) y gestión de cobros (proveedor).
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 11/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Pasarela de pago simulada, recibo, facturas descargables y vencimientos visibles.
 */

const Suscripciones = {
    MODALIDADES: { anual: { titulo: 'Anual', nombre: 'anual' }, mensual: { titulo: 'Mensual', nombre: 'mensual' } },
    ESTADOS: { activa: ['Activa', ''], por_vencer: ['Por vencer', 'estado-abierto'], caducada: ['Caducada', 'inactivo'], sin_suscripcion: ['Sin suscripción', 'sin-suscripcion'] },

    /** Entrada: céntimos. Salida: «1.802,90 €». */
    euros(c) { const [e, d] = (Math.abs(c) / 100).toFixed(2).split('.'); return (c < 0 ? '-' : '') + e.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + d + ' €'; },

    /** Entrada: fecha Y-m-d (o con hora). Salida: «dd/mm/aaaa» o «—». */
    fecha(f) { if (!f) return '—'; const [a, m, d] = String(f).slice(0, 10).split('-'); return `${d}/${m}/${a}`; },

    /** --------------------
     * Diseño lógico: estado, dias --> chip() --> span.
     * Entrada: estado de la suscripción y días restantes.
     * Salida: etiqueta de color con el estado.
     * Descripción: Activa (verde), por vencer (ámbar), caducada (rojo) o sin suscripción (gris).
     * -------------------- */
    chip(estado, dias = null) {
        const [texto, clase] = Suscripciones.ESTADOS[estado] || [estado, ''];
        const s = document.createElement('span'); s.className = 'parque-badge ' + clase;
        s.textContent = texto + (estado === 'por_vencer' && dias !== null ? ` · ${dias} ${dias === 1 ? 'día' : 'días'}` : '');
        return s;
    },

    /** Texto de días restantes legible. */
    restantes(dias) {
        if (dias === null || dias === undefined) return '—';
        if (dias < 0) return `Caducó hace ${-dias} ${dias === -1 ? 'día' : 'días'}`;
        return dias === 0 ? 'Vence hoy' : `${dias} ${dias === 1 ? 'día' : 'días'}`;
    },

    /** --------------------
     * Diseño lógico: id, tipo --> descargar() --> Promesa.
     * Entrada: id de factura y tipo (factura|recibo).
     * Salida: Promesa sin valor; el navegador guarda el PDF.
     * Descripción: Pide el PDF con la sesión y lo descarga con su nombre.
     * -------------------- */
    async descargar(id, tipo) {
        try {
            const { nombre, blob } = await conSesion(() => logica.descargarDocumento(Sesion.token(), id, tipo));
            const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nombre;
            document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000);
        } catch (e) { mensaje(e.message, true); }
    },

    /** Botones de descarga de factura y recibo de una fila. */
    botonesDocumentos(f) {
        const d = document.createElement('div'); d.className = 'acciones';
        d.append(botonPanel('Factura PDF', () => Suscripciones.descargar(f.id_factura, 'factura')), botonPanel('Recibo', () => Suscripciones.descargar(f.id_factura, 'recibo')));
        return d;
    },

    /** Tabla de facturas (con columna de organización para el proveedor). */
    tablaFacturas(facturas, conOrganizacion) {
        const envoltura = document.createElement('div'); envoltura.className = 'tabla-parque';
        const t = document.createElement('table'), cab = t.createTHead().insertRow();
        for (const c of ['Factura', ...(conOrganizacion ? ['Organización'] : []), 'Emitida', 'Periodo', 'Vence', 'Total', 'Pago', 'Documentos']) { const th = document.createElement('th'); th.textContent = c; cab.append(th); }
        const cuerpo = t.createTBody();
        for (const f of facturas) cuerpo.append(filaPanel([f.numero, ...(conOrganizacion ? [f.organizacion] : []), Suscripciones.fecha(f.emitida),
            `${Suscripciones.fecha(f.inicio)} – ${Suscripciones.fecha(f.vencimiento)}`, Suscripciones.fecha(f.vence), Suscripciones.euros(f.total_cent),
            `···· ${f.tarjeta_ultimos4}`, Suscripciones.botonesDocumentos(f)]));
        envoltura.append(t);
        return facturas.length ? envoltura : parrafo('Todavía no hay facturas.', 'subtitulo');
    },

    /** Crea un dato de la lista de métricas. */
    metrica(titulo, valor, detalle = '') {
        const div = document.createElement('div'), dt = document.createElement('dt'), dd = document.createElement('dd');
        div.className = 'tarjeta'; dt.textContent = titulo; dd.textContent = valor; div.append(dt, dd);
        if (detalle) div.append(parrafo(detalle, 'subtitulo'));
        return div;
    },

    /** --------------------
     * Diseño lógico: contenedor --> organizacion() --> Promesa.
     * Entrada: sección donde se pinta.
     * Salida: Promesa sin valor.
     * Descripción: Estado de la suscripción propia, botón de pago o renovación e historial de facturas y pagos.
     * -------------------- */
    async organizacion(contenedor) {
        const d = await conSesion(() => logica.suscripcionOrganizacion(Sesion.token()));
        contenedor.replaceChildren();
        const metricas = document.createElement('dl'); metricas.className = 'parque-metricas';
        const estado = Suscripciones.metrica('Estado', '');
        estado.querySelector('dd').append(Suscripciones.chip(d.estado, d.dias_restantes));
        metricas.append(estado,
            Suscripciones.metrica('Plan contratado', d.plan ? `${d.plan} · ${d.pack} llaveros` : `${d.pack} llaveros`,
                d.importes ? `${Suscripciones.euros(d.importes.anual.total_cent)}/año o ${Suscripciones.euros(d.importes.mensual.total_cent)}/mes (IVA incl.)` + (d.modalidad ? ` · pagas ${Suscripciones.MODALIDADES[d.modalidad].nombre}` : '') : ''),
            Suscripciones.metrica(d.estado === 'caducada' ? 'Caducó el' : 'Vence el', Suscripciones.fecha(d.pagado_hasta), d.pagado_hasta ? Suscripciones.restantes(d.dias_restantes) : 'Aún no hay ningún pago'));
        const tarjeta = document.createElement('section'); tarjeta.className = 'tarjeta suscripcion-cobro';
        const h = document.createElement('h2'); h.textContent = d.estado === 'sin_suscripcion' ? 'Activar la suscripción' : 'Renovar la suscripción';
        tarjeta.append(h);
        if (d.periodo_inicio) tarjeta.append(parrafo(`Periodo actual: del ${Suscripciones.fecha(d.periodo_inicio)} al ${Suscripciones.fecha(d.periodo_fin)}.`));
        if (d.puede_pagar) {
            tarjeta.append(parrafo((d.estado === 'activa' || d.estado === 'por_vencer'
                ? 'Al renovar ahora, el nuevo periodo empieza el día siguiente al vencimiento: no pierdes ningún día pagado.'
                : 'La suscripción empieza hoy.') + ' Puedes pagar un año (te ahorras dos meses) o mes a mes.', 'subtitulo'));
            const pie = document.createElement('div'); pie.className = 'parque-acciones';
            pie.append(botonPanel('Pagar o renovar', () => Suscripciones.pasarela(d, () => Suscripciones.organizacion(contenedor)), ''));
            tarjeta.append(pie);
        } else {
            const avisos = d.modalidad === 'mensual' ? '7 y 1 días' : '30, 7 y 1 días';
            tarjeta.append(parrafo(d.renovable_desde ? `Tu suscripción está pagada. Podrás renovarla a partir del ${Suscripciones.fecha(d.renovable_desde)}; te avisaremos por correo ${avisos} antes del vencimiento.`
                : 'El pack contratado no tiene tarifa: contacta con el proveedor.', 'subtitulo'));
        }
        const facturas = document.createElement('section'); facturas.className = 'tarjeta';
        const hf = document.createElement('h2'); hf.textContent = 'Facturas'; facturas.append(hf, Suscripciones.tablaFacturas(d.facturas, false));
        contenedor.append(metricas, tarjeta, facturas);
        const rechazados = d.pagos.filter(p => p.estado === 'rechazado');
        if (rechazados.length) contenedor.append(parrafo(`Intentos de pago rechazados: ${rechazados.length} (último el ${Suscripciones.fecha(rechazados[0].creado_en)}). No se cobró nada.`, 'subtitulo'));
    },

    /** --------------------
     * Diseño lógico: d, alTerminar --> pasarela() --> Ninguna.
     * Entrada: datos de la suscripción y función para recargar la vista.
     * Salida: Ninguna (abre un diálogo).
     * Descripción: Formulario de la pasarela simulada; tras el pago muestra el recibo con las descargas.
     * -------------------- */
    pasarela(d, alTerminar) {
        let pagar = null;
        const dialogo = document.createElement('dialog'), f = document.createElement('form'); dialogo.className = 'pasarela';
        const h = document.createElement('h2'); h.textContent = 'Pasarela de pago';
        const aviso = parrafo('Pasarela SIMULADA del proyecto: no se cobra dinero real. Usa la tarjeta de prueba 4242 4242 4242 4242 (cualquier fecha futura y CVC). La 4000 0000 0000 0002 simula un pago rechazado.', 'aviso-simulado');
        // Modalidad: anual (por defecto, dos meses gratis) o mensual. Cambia el resumen y el botón.
        const modalidad = document.createElement('fieldset'); modalidad.className = 'pasarela-modalidad';
        const leyenda = document.createElement('legend'); leyenda.textContent = 'Modalidad de pago'; modalidad.append(leyenda);
        for (const p of ['anual', 'mensual']) {
            const l = document.createElement('label'), r = document.createElement('input'), t = document.createElement('span'), s = document.createElement('small');
            r.type = 'radio'; r.name = 'periodo'; r.value = p; r.checked = p === 'anual';
            t.textContent = `${Suscripciones.MODALIDADES[p].titulo} · ${Suscripciones.euros(d.importes[p].total_cent)}`;
            s.textContent = p === 'anual' ? 'Un pago al año: te ahorras dos meses' : 'Un pago cada mes, sin permanencia';
            l.append(r, t, s); modalidad.append(l);
        }
        const resumen = document.createElement('dl'); resumen.className = 'pasarela-resumen';
        const elegido = () => f.querySelector('input[name="periodo"]:checked')?.value || 'anual';
        const pintarResumen = () => {
            const p = elegido(), imp = d.importes[p];
            resumen.replaceChildren();
            for (const [k, v] of [['Concepto', `Suscripción ${Suscripciones.MODALIDADES[p].nombre} · pack ${d.plan} (${d.pack} llaveros)`], ['Base imponible', Suscripciones.euros(imp.base_cent)], ['IVA (21 %)', Suscripciones.euros(imp.iva_cent)], ['Total', Suscripciones.euros(imp.total_cent)]]) {
                const dt = document.createElement('dt'), dd = document.createElement('dd'); dt.textContent = k; dd.textContent = v; resumen.append(dt, dd);
            }
            if (pagar && !pagar.disabled) pagar.textContent = 'Pagar ' + Suscripciones.euros(imp.total_cent);
        };
        modalidad.addEventListener('change', pintarResumen);
        f.append(h, aviso, modalidad, resumen);
        const campos = [['titular', 'Titular de la tarjeta', 'Nombre y apellidos', 'cc-name', 100], ['numero', 'Número de tarjeta', '4242 4242 4242 4242', 'off', 23],
            ['caducidad', 'Caducidad', 'MM/AA', 'off', 5], ['cvc', 'CVC', '123', 'off', 4]];
        const errores = {};
        const fila = document.createElement('div'); fila.className = 'pasarela-fila';
        for (const [nombre, etiqueta, ejemplo, auto, max] of campos) {
            const l = document.createElement('label'), i = document.createElement('input'), e = document.createElement('small');
            l.textContent = etiqueta; i.name = nombre; i.placeholder = ejemplo; i.autocomplete = auto; i.maxLength = max; i.required = true;
            if (nombre !== 'titular') i.inputMode = 'numeric';
            if (nombre === 'numero') i.addEventListener('input', () => { i.value = i.value.replace(/\D/g, '').slice(0, 19).replace(/(\d{4})(?=\d)/g, '$1 '); });
            if (nombre === 'caducidad') i.addEventListener('input', () => { const v = i.value.replace(/\D/g, '').slice(0, 4); i.value = v.length > 2 ? v.slice(0, 2) + '/' + v.slice(2) : v; });
            if (nombre === 'cvc') i.addEventListener('input', () => { i.value = i.value.replace(/\D/g, '').slice(0, 4); });
            e.className = 'error-campo'; errores[nombre] = e; l.append(i, e);
            (nombre === 'caducidad' || nombre === 'cvc' ? fila : f).append(l);
            if (nombre === 'numero') f.append(fila);
        }
        const error = parrafo('', 'error-pasarela'); error.setAttribute('role', 'alert');
        const pie = document.createElement('div'); pie.className = 'parque-acciones';
        const cancelar = botonPanel('Cancelar', () => dialogo.close());
        pagar = document.createElement('button'); pagar.type = 'submit'; pintarResumen();
        pie.append(cancelar, pagar); f.append(error, pie); dialogo.append(f); document.body.append(dialogo);
        f.addEventListener('submit', async ev => {
            ev.preventDefault(); if (pagar.disabled || !f.reportValidity()) return;
            for (const e of Object.values(errores)) e.textContent = ''; error.textContent = '';
            pagar.disabled = cancelar.disabled = true; pagar.textContent = 'Procesando pago…';
            try {
                const r = await conSesion(() => logica.pagarSuscripcion(Sesion.token(), Object.fromEntries(new FormData(f))));
                dialogo.close(); Suscripciones.recibo(r); await alTerminar();
            } catch (e) {
                for (const [campo, texto] of Object.entries(e.campos || {})) if (errores[campo]) errores[campo].textContent = texto;
                error.textContent = e.message;
                if (e.status === 402) await alTerminar();
            } finally { pagar.disabled = cancelar.disabled = false; pintarResumen(); }
        });
        dialogo.addEventListener('cancel', e => { if (pagar.disabled) e.preventDefault(); });
        dialogo.addEventListener('close', () => dialogo.remove(), { once: true });
        dialogo.showModal(); f.querySelector('input').focus();
    },

    /** --------------------
     * Diseño lógico: r --> recibo() --> Ninguna.
     * Entrada: respuesta del pago (recibo, factura, suscripción).
     * Salida: Ninguna (abre un diálogo).
     * Descripción: Recibo en pantalla con la descarga del recibo y de la factura generada.
     * -------------------- */
    recibo(r) {
        const dialogo = document.createElement('dialog'); dialogo.className = 'pasarela';
        const h = document.createElement('h2'); h.textContent = 'Pago aprobado';
        const lista = document.createElement('dl'); lista.className = 'pasarela-resumen';
        for (const [k, v] of [['Importe', Suscripciones.euros(r.recibo.importe_cent)], ['Tarjeta', '···· ' + r.recibo.tarjeta_ultimos4], ['Referencia', r.recibo.referencia],
            ['Fecha', Suscripciones.fecha(r.recibo.fecha) + ' ' + r.recibo.fecha.slice(11, 16)], ['Concepto', r.recibo.concepto],
            ['Periodo', `${Suscripciones.fecha(r.suscripcion.inicio)} – ${Suscripciones.fecha(r.suscripcion.vencimiento)}`], ['Factura', r.factura.numero]]) {
            const dt = document.createElement('dt'), dd = document.createElement('dd'); dt.textContent = k; dd.textContent = v; lista.append(dt, dd);
        }
        const pie = document.createElement('div'); pie.className = 'parque-acciones';
        pie.append(botonPanel('Descargar recibo', () => Suscripciones.descargar(r.factura.id_factura, 'recibo')),
            botonPanel('Descargar factura', () => Suscripciones.descargar(r.factura.id_factura, 'factura')), botonPanel('Cerrar', () => dialogo.close(), ''));
        dialogo.append(h, parrafo('Hemos enviado el justificante al correo de la organización.', 'subtitulo'), lista, pie);
        document.body.append(dialogo); dialogo.addEventListener('close', () => dialogo.remove(), { once: true }); dialogo.showModal();
    },

    /** --------------------
     * Diseño lógico: contenedor --> admin() --> Promesa.
     * Entrada: sección donde se pinta.
     * Salida: Promesa sin valor.
     * Descripción: Proveedor: métricas de cobro, vencimientos por organización (filtrables) y todas las facturas.
     * -------------------- */
    async admin(contenedor) {
        const d = await conSesion(() => logica.suscripcionesAdmin(Sesion.token()));
        contenedor.replaceChildren();
        const r = d.resumen, metricas = document.createElement('dl'); metricas.className = 'parque-metricas';
        metricas.append(Suscripciones.metrica('Activas', r.activas), Suscripciones.metrica('Por vencer (≤ 30 días)', r.por_vencer),
            Suscripciones.metrica('Caducadas / sin pagar', r.caducadas + r.sin_suscripcion), Suscripciones.metrica('Facturado este año', Suscripciones.euros(r.ingresos_anio_cent)));
        const tarjeta = document.createElement('section'); tarjeta.className = 'tarjeta';
        const barra = document.createElement('div'); barra.className = 'toolbar';
        const buscar = document.createElement('input'); buscar.type = 'search'; buscar.placeholder = 'Buscar organización'; buscar.setAttribute('aria-label', 'Buscar organización');
        const filtro = document.createElement('select'); filtro.setAttribute('aria-label', 'Filtrar por estado');
        filtro.append(new Option('Todos los estados', ''), ...Object.entries(Suscripciones.ESTADOS).map(([v, [t]]) => new Option(t, v)));
        barra.append(buscar, filtro);
        const envoltura = document.createElement('div'); envoltura.className = 'tabla-parque';
        const t = document.createElement('table'), cab = t.createTHead().insertRow();
        for (const c of ['Organización', 'Plan', 'Pago', 'Estado', 'Cliente desde', 'Vence', 'Quedan', 'Facturado']) { const th = document.createElement('th'); th.textContent = c; cab.append(th); }
        const cuerpo = t.createTBody(); envoltura.append(t);
        const aviso = parrafo('', 'subtitulo');
        // Primero lo urgente: por vencer, caducadas, sin suscripción y, al final, las activas.
        const orden = { por_vencer: 0, caducada: 1, sin_suscripcion: 2, activa: 3 };
        const filas = [...d.organizaciones].sort((a, b) => orden[a.estado] - orden[b.estado] || (a.dias_restantes ?? 1e9) - (b.dias_restantes ?? 1e9));
        const pintar = () => {
            cuerpo.replaceChildren(...filas.filter(o => (!filtro.value || o.estado === filtro.value) && coincidePanel(buscar.value, o.nombre)).map(o => filaPanel([
                o.nombre, o.plan ? `${o.plan} · ${o.pack}` : String(o.pack), o.modalidad ? Suscripciones.MODALIDADES[o.modalidad].titulo : '—', Suscripciones.chip(o.estado, o.dias_restantes), Suscripciones.fecha(o.cliente_desde),
                Suscripciones.fecha(o.pagado_hasta), Suscripciones.restantes(o.dias_restantes), Suscripciones.euros(o.facturado_cent)])));
            aviso.textContent = cuerpo.childElementCount ? `${cuerpo.childElementCount} organizaciones` : 'No hay organizaciones que coincidan.';
        };
        buscar.addEventListener('input', pintar); filtro.addEventListener('change', pintar); pintar();
        const h = document.createElement('h2'); h.textContent = 'Vencimientos por organización';
        tarjeta.append(h, parrafo('Las organizaciones reciben un correo automático antes del vencimiento: 30, 7 y 1 días si pagan por años; 7 y 1 días si pagan por meses.', 'subtitulo'), barra, envoltura, aviso);
        const facturas = document.createElement('section'); facturas.className = 'tarjeta';
        const hf = document.createElement('h2'); hf.textContent = 'Facturas emitidas'; facturas.append(hf, Suscripciones.tablaFacturas(d.facturas, true));
        contenedor.append(metricas, tarjeta, facturas);
    }
};
