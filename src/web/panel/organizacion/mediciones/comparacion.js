
/*
 * Nombre: comparacion.js
 * Descripción: Representa dos series de parques y sus mapas en la vista de comparación heredada de organización.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de comparacion con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
'use strict';

/** --------------------
 * Diseño lógico: parques --> montarComparacion() --> Ninguna (sin valor de retorno).
 * Entrada: parques.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Devuelve { selector, paneles, lienzo, mapa: new MapaMediciones(lienzo) } calculado a partir del estado y parámetros actuales.
 * -------------------- */
function montarComparacion(parques) {
    const formulario = elemento('form-comparacion');
    const aviso = elemento('aviso-comparacion');
    const lados = ['primero', 'segundo'];
    const botones = formulario.querySelector('button');
    const formato = new Intl.NumberFormat('es-ES', { maximumFractionDigits: 1 });
    const fecha = new Intl.DateTimeFormat('es-ES', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Europe/Madrid' });
    const paneles = lados.map(lado => {
        const paneles = [...document.querySelectorAll('[data-parque-comparado="' + lado + '"]')];
        const selector = formulario.elements[lado];
        selector.replaceChildren(new Option(lado === 'primero' ? 'Selecciona un parque' : 'Sin segundo parque', ''),
            ...parques.map(parque => new Option(parque.nombre, parque.id_parque)));
        const lienzo = paneles[1].querySelector('[data-mapa]');
        return { selector, paneles, lienzo, mapa: new MapaMediciones(lienzo) };
    });
    if (!parques.length) {
        botones.disabled = true;
        aviso.textContent = 'Crea un parque para consultar sus mediciones.';
        return;
    }

    /** --------------------
     * Diseño lógico: { paneles, lienzo, mapa }, nombre, datos, escala --> representar() --> Ninguna (sin valor de retorno).
     * Entrada: { paneles, lienzo, mapa }, nombre, datos, escala.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Actualiza métricas, series y mapas con los datos recibidos de comparación de parques.
     * -------------------- */
    function representar({ paneles, lienzo, mapa }, nombre, datos, escala) {
        for (const panel of paneles) {
            panel.hidden = false;
            panel.closest('[data-bloque]').hidden = false;
            panel.querySelector('[data-nombre]').textContent = nombre;
        }
        const [grafico, panelMapa, lecturas] = paneles;
        const resumen = datos.resumen;
        const etiquetas = [];
        if (resumen.total) {
            etiquetas.push(resumen.total + ' mediciones', 'Mínima ' + formato.format(resumen.minimo),
                'Media ' + formato.format(resumen.media), 'Máxima ' + formato.format(resumen.maximo) + ' ppb');
        }
        if (datos.simuladas) etiquetas.push(datos.simuladas + ' simuladas');
        if (datos.mapa_limitado) etiquetas.push('Mapa limitado a 1.500 ubicaciones');
        if (datos.serie_limitada) etiquetas.push('Últimos 90 días con datos en el gráfico');
        grafico.querySelector('[data-resumen]').textContent = etiquetas.join(' · ') || 'Sin mediciones en el periodo.';
        mapa.dibujar(datos.puntos, 'O3', true);
        const avisoMapa = panelMapa.querySelector('[data-aviso-mapa]');
        avisoMapa.textContent = !window.L ? 'No se pudo cargar el mapa.' : 'No hay puntos con ubicación para este periodo.';
        avisoMapa.hidden = !lienzo.hidden;
        const destino = grafico.querySelector('[data-grafico]');
        destino.replaceChildren();
        if (datos.serie.length) dibujarSerieOrganizacion(destino, datos.serie, escala, formato);
        lecturas.querySelector('[data-aviso-lecturas]').hidden = datos.mediciones.length !== 0;
        lecturas.querySelector('[data-lecturas]').replaceChildren(...datos.mediciones.map(medicion => filaTabla([
            fecha.format(new Date(medicion.fecha_hora)), formato.format(medicion.valor) + ' ppb',
            medicion.simulada ? 'Simulada' : 'Registrada'
        ])));
    }

    formulario.addEventListener('submit', async evento => {
        evento.preventDefault();
        const { primero, segundo, desde, hasta } = Object.fromEntries(new FormData(formulario));
        if (botones.disabled) return;
        if (primero === segundo || (desde && hasta && desde > hasta)) {
            aviso.textContent = primero === segundo ? 'Selecciona dos parques distintos.' : 'La fecha inicial debe ser anterior o igual a la final.';
            return;
        }
        botones.disabled = true;
        aviso.textContent = 'Consultando mediciones…';
        for (const bloque of document.querySelectorAll('[data-bloque]')) bloque.hidden = true;
        for (const entrada of paneles) for (const panel of entrada.paneles) panel.hidden = true;
        try {
            const seleccion = [primero, segundo].filter(Boolean);
            const respuestas = await Promise.all(seleccion.map(id => conSesion(() =>
                logica.historialDelParque(Sesion.token(), { parques: id, desde, hasta, tipo: 'O3' }))));
            const dias = respuestas.flatMap(datos => datos.serie.map(muestra => Date.parse(muestra.dia)));
            const maximo = Math.max(1, ...respuestas.flatMap(datos => datos.serie.map(muestra => Number(muestra.media))));
            const escala = { inicio: Math.min(...dias), fin: Math.max(...dias), maximo: Math.ceil(maximo / 3) * 3 };
            respuestas.forEach((datos, indice) => representar(paneles[indice],
                parques.find(parque => String(parque.id_parque) === seleccion[indice]).nombre, datos, escala));
            aviso.textContent = 'Ozono en ppb. Los gráficos usan la misma escala.';
        } catch (error) {
            aviso.textContent = error.message;
        } finally {
            botones.disabled = false;
        }
    });
    paneles[0].selector.value = parques[0].id_parque;
    if (parques.length > 1) paneles[1].selector.value = parques[1].id_parque;
    formulario.requestSubmit();
}

/** --------------------
 * Diseño lógico: destino, serie, { inicio, fin, maximo }, formato --> dibujarSerieOrganizacion() --> Ninguna (sin valor de retorno).
 * Entrada: destino, serie, { inicio, fin, maximo }, formato.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Devuelve nodo calculado a partir del estado y parámetros actuales.
 * -------------------- */
function dibujarSerieOrganizacion(destino, serie, { inicio, fin, maximo }, formato) {
    const crear = /** Entrada: etiqueta, atributos, contenido. Salida: Nodo SVG. Descripción: Crea el nodo SVG y aplica sus atributos y texto. */ (nombre, atributos, contenido) => {
        const nodo = document.createElementNS('http://www.w3.org/2000/svg', nombre);
        for (const [clave, valor] of Object.entries(atributos)) nodo.setAttribute(clave, valor);
        if (contenido !== undefined) nodo.textContent = contenido;
        return nodo;
    };
    const grafico = crear('svg', { viewBox: '0 0 360 180', role: 'img', 'aria-label': 'Evolución diaria del ozono en ppb' });
    const base = 152;
    for (let paso = 0; paso <= 3; paso++) {
        const y = base - paso * 44;
        grafico.append(crear('line', { x1: 8, x2: 306, y1: y, y2: y, class: 'organizacion-rejilla' }),
            crear('text', { x: 312, y: y + 4 }, formato.format(maximo * paso / 3)));
    }
    const puntos = serie.map(({ dia, media }) => [
        inicio === fin ? 157 : 8 + 298 * (Date.parse(dia) - inicio) / (fin - inicio),
        base - 132 * Number(media) / maximo
    ]);
    const trazo = puntos.map(punto => punto.join(',')).join(' ');
    const primero = puntos[0];
    const ultimo = puntos.at(-1);
    grafico.append(crear('polygon', { points: primero[0] + ',' + base + ' ' + trazo + ' ' + ultimo[0] + ',' + base, class: 'organizacion-area' }),
        crear('polyline', { points: trazo, class: 'organizacion-linea' }));
    for (const [indice, [x, y]] of puntos.entries()) {
        const punto = crear('circle', { cx: x, cy: y, r: 3, class: 'organizacion-punto' });
        punto.append(crear('title', {}, serie[indice].dia + ' · ' + formato.format(serie[indice].media) + ' ppb'));
        grafico.append(punto);
    }
    const dia = /** Entrada: fecha. Salida: Text. Descripción: Formatea el día para comparar las series de parques. */ tiempo => new Date(tiempo).toISOString().slice(0, 10);
    grafico.append(crear('text', { x: 8, y: 174 }, dia(inicio)));
    if (fin !== inicio) grafico.append(crear('text', { x: 306, y: 174, 'text-anchor': 'end' }, dia(fin)));
    destino.append(grafico);
}
