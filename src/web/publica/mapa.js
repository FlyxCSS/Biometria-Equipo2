/*
 * Nombre: mapa.js
 * Descripción: Mapa público del ozono de la web de OZORA.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 11/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Pide a /api/v1/publico/ozono las medias por celdas y dibuja las nubes con la misma interpolación fija de 50-100 m y
 *             escala de color que el panel (dibujarZonas y colorOzono de mediciones.js). Sin puntos ni recorridos.
 */
'use strict';
const BASE_MAPA = document.documentElement.dataset.basePath || '';
const contenedorMapa = document.getElementById('mapa-publico');
const estadoMapa = document.getElementById('mp-estado');
const formatoEntero = new Intl.NumberFormat('es-ES', { useGrouping: 'always' });
const formatoDecimal = new Intl.NumberFormat('es-ES', { maximumFractionDigits: 1 });
let mapaPublico = null, capaNubes = null, celdasProyectadas = [], peticionActual = 0;

/** --------------------
 * Diseño lógico: ninguna --> crearMapa() --> Ninguna (sin valor de retorno).
 * Entrada: ninguna.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Crea el mapa Leaflet con fondo OpenStreetMap/Esri; la rueda solo hace zoom tras pulsar el mapa,
 *              para no atrapar el scroll de la página.
 * -------------------- */
function crearMapa() {
    mapaPublico = L.map(contenedorMapa, { scrollWheelZoom: false, zoomSnap: 0.5 }).setView([40.2, -3.7], 6);
    const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18, attribution: '© OpenStreetMap contributors', referrerPolicy: 'strict-origin-when-cross-origin',
    }).addTo(mapaPublico);
    const satelite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18, attribution: 'Imágenes © Esri', referrerPolicy: 'strict-origin-when-cross-origin',
    });
    L.control.layers({ 'Mapa': osm, 'Satélite': satelite }, null, { position: 'topright', collapsed: false }).addTo(mapaPublico);
    L.control.scale({ imperial: false }).addTo(mapaPublico);
    capaNubes = L.layerGroup().addTo(mapaPublico);
    mapaPublico.on('focus click', () => mapaPublico.scrollWheelZoom.enable());
    mapaPublico.on('mouseout blur', () => mapaPublico.scrollWheelZoom.disable());
    mapaPublico.on('moveend', pintarNubes);
    mapaPublico.on('click', evento => mostrarValor(evento.latlng));
}

/** --------------------
 * Diseño lógico: ninguna --> pantallaPorMetro() --> R.
 * Entrada: ninguna.
 * Salida: píxeles de pantalla por metro real en el centro de la vista.
 * Descripción: Escala para convertir la distancia fija de interpolación (50-100 m) a píxeles.
 * -------------------- */
function pantallaPorMetro() {
    const tam = mapaPublico.getSize(), limites = mapaPublico.getBounds();
    const factor = Math.max(.087, Math.cos(mapaPublico.getCenter().lat * Math.PI / 180));
    const ne = L.CRS.EPSG3857.project(limites.getNorthEast()), so = L.CRS.EPSG3857.project(limites.getSouthWest());
    return tam.x / Math.max(1e-9, (ne.x - so.x) * factor);
}

/** --------------------
 * Diseño lógico: ninguna --> pintarNubes() --> Ninguna (sin valor de retorno).
 * Entrada: ninguna.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Dibuja cada zona con su interpolación fija de 50-100 m (dibujarZonas de mediciones.js), igual en
 *              cualquier zoom: al alejar, las zonas conservan su color en vez de mezclarse en una media.
 * -------------------- */
function pintarNubes() {
    capaNubes.clearLayers();
    if (!celdasProyectadas.length) return;
    const tam = mapaPublico.getSize(), limites = mapaPublico.getBounds();
    const lienzo = document.createElement('canvas');
    lienzo.width = Math.max(1, Math.min(480, Math.ceil(tam.x / 3)));
    lienzo.height = Math.max(1, Math.min(360, Math.ceil(tam.y / 3)));
    const escala = lienzo.width / tam.x;
    const pintadas = dibujarZonas(lienzo.getContext('2d'), lienzo.width, lienzo.height, celdasProyectadas,
        p => { const q = mapaPublico.latLngToContainerPoint([p.lat, p.lng]); return [q.x * escala, q.y * escala]; },
        pantallaPorMetro() * escala, ZONA_MINIMA_PX * escala, colorOzono);
    if (pintadas) L.imageOverlay(lienzo.toDataURL(), limites, { opacity: .8, interactive: false, className: 'mp-nubes' }).addTo(capaNubes);
}

/** --------------------
 * Diseño lógico: latlng --> mostrarValor() --> Ninguna (sin valor de retorno).
 * Entrada: coordenadas pulsadas.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Abre una ventanita con el ozono de la zona pulsada (la más cercana dentro de su radio), o avisa de
 *              que no hay datos cerca.
 * -------------------- */
function mostrarValor(latlng) {
    if (!celdasProyectadas.length) return;
    const pulsado = mapaPublico.latLngToContainerPoint(latlng);
    const radio = Math.max(ZONA_MAXIMA * pantallaPorMetro(), ZONA_MINIMA_PX);
    let zona = null, mejor = radio;
    for (const p of celdasProyectadas) {
        const d = pulsado.distanceTo(mapaPublico.latLngToContainerPoint([p.lat, p.lng]));
        if (d < mejor) { mejor = d; zona = p; }
    }
    const caja = document.createElement('div');
    caja.className = 'mp-popup';
    if (zona) {
        const valor = document.createElement('strong');
        valor.textContent = formatoDecimal.format(zona.local) + ' ppb';
        const nivel = document.createElement('span');
        nivel.className = 'mp-nivel nivel-' + nivelOzono(zona.local);
        nivel.textContent = 'Calidad ' + nivelOzono(zona.local);
        caja.append('Ozono estimado aquí', valor, nivel);
    } else {
        caja.append('Sin mediciones cerca de este punto.');
    }
    L.popup({ closeButton: false, autoPanPadding: [20, 20] }).setLatLng(latlng).setContent(caja).openOn(mapaPublico);
}

/** --------------------
 * Diseño lógico: id, texto --> escribir() --> Ninguna (sin valor de retorno).
 * Entrada: id del elemento y texto.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Pone el texto en el elemento indicado.
 * -------------------- */
function escribir(id, texto) { document.getElementById(id).textContent = texto; }

/** --------------------
 * Diseño lógico: resumen --> pintarResumen() --> Ninguna (sin valor de retorno).
 * Entrada: resumen del periodo devuelto por la API.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Rellena las cifras del periodo y la fecha de la última medición.
 * -------------------- */
function pintarResumen(resumen) {
    const hay = resumen.total > 0;
    escribir('mp-media', hay ? formatoDecimal.format(resumen.media) : '—');
    escribir('mp-maximo', hay ? formatoEntero.format(resumen.maximo) : '—');
    escribir('mp-total', formatoEntero.format(resumen.total));
    escribir('mp-zonas', formatoEntero.format(resumen.zonas));
    const nivel = document.getElementById('mp-nivel');
    nivel.className = 'mp-nivel' + (hay ? ' nivel-' + nivelOzono(resumen.media) : '');
    nivel.textContent = hay ? 'Calidad ' + nivelOzono(resumen.media) : '';
    const partes = [];
    if (resumen.ultima) partes.push('Última medición: ' + new Date(resumen.ultima).toLocaleString('es-ES',
        { timeZone: 'Europe/Madrid', dateStyle: 'long', timeStyle: 'short' }) + '.');
    if (resumen.simuladas > 0) partes.push('Incluye datos simulados de demostración.');
    escribir('mp-actualizado', partes.join(' '));
}

/** --------------------
 * Diseño lógico: periodo --> cargar() --> Promise<void>.
 * Entrada: periodo en días.
 * Salida: Promise<void>.
 * Descripción: Pide las celdas del periodo, ajusta el encuadre a los datos y redibuja. Ignora respuestas antiguas.
 * -------------------- */
async function cargar(periodo) {
    const peticion = ++peticionActual;
    estadoMapa.hidden = false;
    estadoMapa.textContent = 'Cargando las mediciones…';
    try {
        const respuesta = await fetch(`${BASE_MAPA}/api/v1/publico/ozono?periodo=${encodeURIComponent(periodo)}`, { headers: { Accept: 'application/json' } });
        const cuerpo = await respuesta.json();
        if (!respuesta.ok || !cuerpo.ok) throw new Error(cuerpo?.error?.mensaje || 'Error al cargar');
        if (peticion !== peticionActual) return;
        const { celdas, resumen } = cuerpo.data;
        pintarResumen(resumen);
        celdasProyectadas = valoresDeZona(celdas.map(c => {
            const m = L.CRS.EPSG3857.project(L.latLng(c.latitud, c.longitud));
            return { x: m.x, y: m.y, lat: c.latitud, lng: c.longitud, valor: c.media };
        }));
        mapaPublico.closePopup();
        if (celdas.length) {
            estadoMapa.hidden = true;
            const limites = L.latLngBounds(celdas.map(c => [c.latitud, c.longitud]));
            mapaPublico.fitBounds(limites, { padding: [40, 40], maxZoom: 15 });
        } else {
            estadoMapa.textContent = 'Todavía no hay mediciones en este periodo. Prueba con uno más largo.';
        }
        pintarNubes();
    } catch (error) {
        if (peticion !== peticionActual) return;
        estadoMapa.hidden = false;
        estadoMapa.textContent = 'No se han podido cargar las mediciones. Inténtalo de nuevo en unos minutos.';
    }
}

if (contenedorMapa && window.L) {
    crearMapa();
    const botones = [...document.querySelectorAll('[data-periodo]')];
    botones.forEach(boton => boton.addEventListener('click', () => {
        botones.forEach(b => b.setAttribute('aria-pressed', String(b === boton)));
        cargar(boton.dataset.periodo);
    }));
    cargar(botones.find(b => b.getAttribute('aria-pressed') === 'true')?.dataset.periodo || '30');
} else if (estadoMapa) {
    estadoMapa.textContent = 'No se ha podido cargar el mapa.';
}
