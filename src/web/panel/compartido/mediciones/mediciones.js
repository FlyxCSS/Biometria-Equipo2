/*
 * Nombre: mediciones.js
 * Descripción: Piezas de mediciones reutilizables por los paneles: filas de tabla y mapa de puntos.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Tablas y mapa Leaflet de mediciones; base para el mapa de calor y los filtros de organización y admin.
 */
'use strict';



/** --------------------
 * Diseño lógico: valores: [Dato] --> filaTabla() -->
 * Dato <--
 * Descripción: Fila de tabla con texto seguro o nodos (botones) por celda
 * -------------------- */
function filaTabla(valores) {
    const fila = document.createElement('tr');
    for (const valor of valores) {
        const celda = document.createElement('td');
        celda.append(valor);
        fila.append(celda);
    }
    return fila;
}



/** --------------------
 * Diseño lógico: ppb: R --> colorOzono() -->
 * Text <--
 * Descripción: Escala FIJA según los umbrales de la UE (la misma que el mapa de calor de la app): verde hasta 40 ppb,
 * amarillo en 60 (valor objetivo, 120 µg/m³), naranja en 90 (información, 180 µg/m³), rojo desde 120 (alerta, 240 µg/m³)
 * -------------------- */
const ESCALA_OZONO = [[0, [76, 175, 96]], [40, [107, 180, 110]], [60, [226, 181, 74]], [90, [230, 120, 45]], [120, [210, 50, 45]]];
function colorOzono(ppb) {
    if (ppb <= ESCALA_OZONO[0][0]) return `rgb(${ESCALA_OZONO[0][1].join(',')})`;
    for (let i = 1; i < ESCALA_OZONO.length; i++) {
        const [hasta, c2] = ESCALA_OZONO[i], [desde, c1] = ESCALA_OZONO[i - 1];
        if (ppb <= hasta) {
            const t = (ppb - desde) / (hasta - desde);
            return `rgb(${c1.map((v, k) => Math.round(v + (c2[k] - v) * t)).join(',')})`;
        }
    }
    return `rgb(${ESCALA_OZONO[ESCALA_OZONO.length - 1][1].join(',')})`;
}



/** Mapa de puntos de medición sobre OpenStreetMap. Un objeto por contenedor. */
class MapaMediciones {
    #contenedor;
    #mapa = null;
    #capa = null;

    constructor(contenedor) { this.#contenedor = contenedor; }

    /** --------------------
     * Diseño lógico: puntos: [Dato] --> dibujar() -->
     * Descripción: Pinta un círculo por zona (latitud, longitud, media, total); oculta el mapa si no hay puntos o Leaflet
     * -------------------- */
    dibujar(puntos, tipo = 'O3', calor = false) {
        this.#capa?.clearLayers();
        this.#contenedor.hidden = !puntos.length || !window.L;
        if (this.#contenedor.hidden) return;
        if (!this.#mapa) {
            this.#mapa = L.map(this.#contenedor);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19, referrerPolicy: 'strict-origin-when-cross-origin',
                attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(this.#mapa);
            this.#capa = L.featureGroup().addTo(this.#mapa);
        }
        this.#mapa.invalidateSize();
        for (const punto of puntos) {
            const valor = Number(punto.media);
            const temperatura = tipo === 'TEMPERATURA';
            const color = temperatura
                ? (valor < 0 ? '#345bca' : valor < 15 ? '#71c2e0' : valor < 30 ? '#f8d774' : '#c7392e')
                : colorOzono(valor);
            const detalle = parrafo('Media: ' + valor.toLocaleString('es-ES', { maximumFractionDigits: 2 })
                + (temperatura ? ' °C' : ' ppb') + ' · Mediciones: ' + Number(punto.total));
            const coordenadas = [Number(punto.latitud), Number(punto.longitud)];
            if (calor) L.circleMarker(coordenadas, { radius: 34, color, stroke: false, fillOpacity: 0.19, interactive: false }).addTo(this.#capa);
            L.circleMarker(coordenadas, {
                radius: Math.min(12, 4 + Math.sqrt(Number(punto.total))), color, fillOpacity: 0.7,
            }).bindPopup(detalle).addTo(this.#capa);
        }
        this.#mapa.fitBounds(this.#capa.getBounds(), { padding: [20, 20], maxZoom: 17 });
    }
}
