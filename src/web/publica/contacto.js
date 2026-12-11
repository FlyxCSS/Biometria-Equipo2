/*
 * Nombre: contacto.js
 * Descripción: Página de contacto de OZORA: envío de la solicitud y elección del pack.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: El pack elegido (por ?pack=N o en el formulario) se resume junto al texto y se escribe en la primera
 *             línea del mensaje, que es lo que guarda el servidor; el resto del mensaje del usuario se conserva.
 */
'use strict';
const RUTA_BASE = document.documentElement.dataset.basePath || '';
const logica = new LogicaFake(RUTA_BASE);
const formularioContacto = document.getElementById('form-contacto');
const resultadoContacto = document.getElementById('resultado-contacto');
const mensaje = document.getElementById('necesidades-contacto');

// Los mismos packs y precios que la página de producto.
const PACKS = {
    10: { nombre: 'Piloto', precio: '1.490 €/año', unidad: '149 € por llavero y año',
        incluye: ['10 llaveros SENDA REV07', 'App Android para todo el equipo', 'Panel web con mapa y estadísticas', 'Soporte por correo'] },
    25: { nombre: 'Parque', precio: '3.250 €/año', unidad: '130 € por llavero y año',
        incluye: ['25 llaveros SENDA REV07', 'Todo lo del pack Piloto', 'Varios parques y jefes de parque', 'Exportación de mediciones', 'Sesión de formación en línea'] },
    50: { nombre: 'Red', precio: '5.750 €/año', unidad: '115 € por llavero y año',
        incluye: ['50 llaveros SENDA REV07', 'Todo lo del pack Parque', 'Soporte prioritario', 'Formación presencial', 'Sustitución de llaveros averiados'] },
};
const lineaPack = /** Entrada: pack. Salida: Text. Descripción: Compone la línea del interés comercial del pack en el formulario de contacto. */ cupo => `Nos interesa el pack ${PACKS[cupo].nombre} de ${cupo} llaveros (${PACKS[cupo].precio}).`;
const LINEA_GENERADA = /^Nos interesa el pack \S+ de \d+ llaveros \([^)]*\)\.\n?/;

/** --------------------
 * Diseño lógico: cupo --> elegirPack() --> Ninguna (sin valor de retorno).
 * Entrada: cupo.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Muestra el resumen del pack y pone su línea al principio del mensaje, sustituyendo la anterior.
 * -------------------- */
function elegirPack(cupo) {
    const pack = PACKS[cupo];
    const resumen = document.getElementById('resumen-pack');
    // Sin pack: estado propio («Sin pack seleccionado»), con otro estilo y sin lista.
    resumen.classList.toggle('vacio', !pack);
    document.getElementById('resumen-titulo').textContent = pack ? `Pack ${pack.nombre} · ${cupo} llaveros` : 'Sin pack seleccionado';
    document.getElementById('resumen-precio').textContent = pack ? pack.precio : '';
    document.getElementById('resumen-unidad').textContent = pack ? pack.unidad
        : 'Elige uno en el formulario o cuéntanos tu caso y te recomendamos el tamaño.';
    document.getElementById('resumen-enlace').textContent = pack ? 'Comparar los packs' : 'Ver los packs';
    document.getElementById('resumen-incluye').replaceChildren(...(pack ? pack.incluye : []).map(texto => {
        const li = document.createElement('li');
        li.textContent = texto;
        return li;
    }));
    {
        resumen.classList.remove('entra');
        void resumen.offsetWidth; // reinicia la animación de entrada
        resumen.classList.add('entra');
    }
    const resto = mensaje.value.replace(LINEA_GENERADA, '');
    mensaje.value = pack ? lineaPack(cupo) + '\n' + resto : resto;
    const direccion = new URL(location.href);
    if (pack) direccion.searchParams.set('pack', cupo); else direccion.searchParams.delete('pack');
    history.replaceState(null, '', direccion);
}

formularioContacto.querySelectorAll('input[name="pack"]').forEach(opcion => {
    opcion.addEventListener('change', () => elegirPack(opcion.value));
});
const packInicial = new URLSearchParams(location.search).get('pack');
if (PACKS[packInicial]) {
    formularioContacto.querySelector(`input[name="pack"][value="${packInicial}"]`).checked = true;
    elegirPack(packInicial);
}

/** --------------------
 * Diseño lógico: evento --> solicitarInformacion() --> Dato.
 * Entrada: evento.
 * Salida: Dato.
 * Descripción: Guarda la solicitud en el servidor y solo confirma cuando este la acepta.
 * -------------------- */
async function solicitarInformacion(evento) {
    evento.preventDefault();
    const boton = formularioContacto.querySelector('button[type="submit"]');
    if (boton.disabled) return;
    boton.disabled = true;
    resultadoContacto.textContent = '';
    resultadoContacto.classList.remove('error');
    try {
        const { nombre, organizacion, correo, mensaje: texto, sitio_web } = Object.fromEntries(new FormData(formularioContacto));
        // Antispam: campo trampa y segundos que lleva abierta la página (una persona tarda más de 3 s en rellenarlo).
        const contenido = await logica.registrarSolicitud({ nombre, organizacion, correo, mensaje: texto,
            sitio_web: sitio_web || '', segundos: Math.round(performance.now() / 1000) });
        resultadoContacto.textContent = contenido.mensaje;
        formularioContacto.reset();
        elegirPack('');
    } catch (error) {
        resultadoContacto.classList.add('error');
        resultadoContacto.textContent = error instanceof TypeError || error.name === 'TimeoutError'
            ? 'No hemos podido confirmar la recepción. Comprueba la conexión antes de reintentar.' : error.message;
    } finally { boton.disabled = false; }
}
formularioContacto.addEventListener('submit', solicitarInformacion);
