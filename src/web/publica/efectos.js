/*
 * Nombre: efectos.js
 * Descripción: Efectos comunes de la web pública de OZORA (portada, producto, mapa y contacto).
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 11/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Cabecera fija que se oculta al bajar y reaparece al subir (translúcida al separarse del inicio),
 *             aparición escalonada de [data-revelar] y contadores [data-contador]. Respeta «reducir movimiento».
 */
'use strict';
document.documentElement.classList.add('js');
const movimientoReducido = matchMedia('(prefers-reduced-motion: reduce)').matches;

/** --------------------
 * Diseño lógico: elemento --> animarContador() --> Ninguna (sin valor de retorno).
 * Entrada: elemento con data-contador (y opcionalmente data-decimales y data-miles).
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Cuenta desde 0 hasta data-contador con formato español (decimales y separador de miles).
 * -------------------- */
function animarContador(elemento) {
    const destino = Number(elemento.dataset.contador);
    const decimales = Number(elemento.dataset.decimales || 0);
    const formato = new Intl.NumberFormat('es-ES', { minimumFractionDigits: decimales, maximumFractionDigits: decimales,
        useGrouping: 'miles' in elemento.dataset ? 'always' : false });
    if (movimientoReducido) { elemento.textContent = formato.format(destino); return; }
    const duracion = 1400, inicio = performance.now();
    cancelAnimationFrame(elemento._animacion);
    const paso = /** Entrada: instante. Salida: Ninguna. Descripción: Avanza el contador y pide el siguiente fotograma. */ ahora => {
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
        if (elemento.hasAttribute('data-contador')) animarContador(elemento);
        elemento.querySelectorAll('[data-contador]:not([data-reinicia])').forEach(animarContador);
        observadorRevelar.unobserve(elemento);
    }
}, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
document.querySelectorAll('[data-revelar]').forEach(elemento => {
    const hermanos = [...elemento.parentElement.children].filter(h => h.hasAttribute('data-revelar'));
    elemento.style.setProperty('--retraso', `${Math.min(hermanos.indexOf(elemento), 6) * 0.09}s`);
    observadorRevelar.observe(elemento);
});

/* Cabecera: se oculta al bajar y vuelve al subir; con fondo translúcido en cuanto deja de estar arriba del todo. */
const cabecera = document.querySelector('.navegacion');
if (cabecera) {
    let anterior = scrollY, pendiente = false;
    const actualizarCabecera = /** Entrada: ninguna. Salida: Ninguna. Descripción: Decide si la cabecera se muestra, se oculta o lleva fondo. */ () => {
        pendiente = false;
        const actual = Math.max(0, scrollY);
        const alto = cabecera.offsetHeight;
        cabecera.classList.toggle('desplazada', actual > 8);
        // No se oculta si tiene el foco (navegación con teclado) ni en los primeros píxeles.
        if (actual > anterior + 4 && actual > alto && !cabecera.contains(document.activeElement)) cabecera.classList.add('oculta');
        else if (actual < anterior - 4 || actual <= alto) cabecera.classList.remove('oculta');
        anterior = actual;
    };
    addEventListener('scroll', () => { if (!pendiente) { pendiente = true; requestAnimationFrame(actualizarCabecera); } }, { passive: true });
    cabecera.addEventListener('focusin', () => cabecera.classList.remove('oculta'));
    actualizarCabecera();
}
