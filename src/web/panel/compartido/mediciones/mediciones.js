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
    dibujar(puntos) {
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
            const detalle = parrafo('Media: ' + Number(punto.media).toLocaleString('es-ES', { maximumFractionDigits: 2 })
                + ' ppb · Mediciones: ' + Number(punto.total));
            L.circleMarker([Number(punto.latitud), Number(punto.longitud)], {
                radius: Math.min(12, 4 + Math.sqrt(Number(punto.total))), color: '#146b52', fillOpacity: 0.65,
            }).bindPopup(detalle).addTo(this.#capa);
        }
        this.#mapa.fitBounds(this.#capa.getBounds(), { padding: [20, 20], maxZoom: 17 });
    }
}
