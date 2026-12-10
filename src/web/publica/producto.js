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
document.documentElement.classList.add('js');
const movimientoReducido = matchMedia('(prefers-reduced-motion: reduce)').matches;

/** --------------------
 * Diseño lógico: elemento --> animarContador() --> Ninguna (sin valor de retorno).
 * Entrada: elemento.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Cuenta desde 0 hasta data-contador con formato español (decimales y separador de miles).
 * -------------------- */
function animarContador(elemento) {
    const destino = Number(elemento.dataset.contador);
    const decimales = Number(elemento.dataset.decimales || 0);
    const formato = new Intl.NumberFormat('es-ES', { minimumFractionDigits: decimales, maximumFractionDigits: decimales, useGrouping: 'miles' in elemento.dataset ? 'always' : false });
    if (movimientoReducido) { elemento.textContent = formato.format(destino); return; }
    const duracion = 1400, inicio = performance.now();
    cancelAnimationFrame(elemento._animacion);
    const paso = /** Entrada: instante de animación. Salida: Ninguna. Descripción: Actualiza la animación de la página de producto y solicita el siguiente fotograma. */ ahora => {
        const t = Math.min(1, (ahora - inicio) / duracion);
        elemento.textContent = formato.format(destino * (1 - Math.pow(1 - t, 3)));
        if (t < 1) elemento._animacion = requestAnimationFrame(paso);
    };
    elemento._animacion = requestAnimationFrame(paso);
}

/* Aparición al entrar en pantalla; los hermanos aparecen escalonados. */
const observadorRevelar = new IntersectionObserver(entradas => {
    for (const entrada of entradas) {
        if (!entrada.isIntersecting) continue;
        const elemento = entrada.target;
        elemento.classList.add('visible');
        elemento.querySelectorAll('[data-contador]').forEach(animarContador);
        observadorRevelar.unobserve(elemento);
    }
}, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
document.querySelectorAll('[data-revelar]').forEach(elemento => {
    const hermanos = [...elemento.parentElement.children].filter(h => h.hasAttribute('data-revelar'));
    elemento.style.setProperty('--retraso', `${Math.min(hermanos.indexOf(elemento), 6) * 0.09}s`);
    observadorRevelar.observe(elemento);
});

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
