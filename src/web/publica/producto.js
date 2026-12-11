/*
 * Nombre: producto.js
 * Descripción: Animaciones de la página de producto de OZORA.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Aparición escalonada al hacer scroll, contadores y teléfono que cambia de pantalla según el paso visible.
 *             Respeta «reducir movimiento»: en ese caso todo se muestra directamente.
 */
'use strict';

// La aparición al hacer scroll y animarContador() están en efectos.js, compartido con el resto de la web pública.

/* Teléfono: la pantalla activa sigue al paso que está en el centro de la ventana. */
const pantallas = [...document.querySelectorAll('.pantalla')];
const pasos = [...document.querySelectorAll('.paso')];
let pasoActivo = -1;
/** --------------------
 * Diseño lógico: indice --> activarPaso() --> Ninguna (sin valor de retorno).
 * Entrada: indice.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Marca el paso y muestra su pantalla, reiniciando sus contadores.
 * -------------------- */
function activarPaso(indice) {
    if (indice === pasoActivo) return;
    pasoActivo = indice;
    pasos.forEach((p, i) => p.classList.toggle('activo', i === indice));
    pantallas.forEach((p, i) => {
        const activa = i === indice;
        p.classList.toggle('activa', activa);
        if (activa) p.querySelectorAll('[data-reinicia]').forEach(animarContador);
    });
}
const observadorPasos = new IntersectionObserver(entradas => {
    for (const entrada of entradas) if (entrada.isIntersecting) activarPaso(pasos.indexOf(entrada.target));
// En móvil el teléfono ocupa la parte alta de la pantalla: cuenta el paso que se lee debajo de él.
}, { rootMargin: matchMedia('(max-width: 960px)').matches ? '-72% 0px -18% 0px' : '-45% 0px -45% 0px' });
pasos.forEach(paso => observadorPasos.observe(paso));
const observadorTelefono = new IntersectionObserver(([entrada]) => {
    if (entrada.isIntersecting && pasoActivo === -1) activarPaso(0);
}, { threshold: 0.3 });
const telefono = document.querySelector('.telefono');
if (telefono) observadorTelefono.observe(telefono);
