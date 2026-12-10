/*
 * Nombre: inicio.js
 * Descripción: Inicializa la sesión y las herramientas comunes del panel del jefe.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Fecha: 07/12/2026
 * Aportación: Conserva el control de acceso y documenta las utilidades de presentación.
 */
'use strict';

const vistaParque = document.body.dataset.vista;
const fechaParque = new Intl.DateTimeFormat('es-ES', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Europe/Madrid' });
const horaParque = new Intl.DateTimeFormat('es-ES', { hour: '2-digit', minute: '2-digit', timeZone: 'Europe/Madrid' });
const numeroParque = new Intl.NumberFormat('es-ES', { maximumFractionDigits: 2 });
const unidadParque = /** Entrada: unidad. Salida: Text. Descripción: Traduce C a °C y conserva las demás unidades. */ unidad => unidad === 'C' ? '°C' : unidad;
const valorParque = /** Entrada: valor, unidad. Salida: Text. Descripción: Compone el valor localizado y la unidad de la medición. */ (valor, unidad) => numeroParque.format(valor) + ' ' + unidadParque(unidad);

/** --------------------
 * Diseño lógico: clave, valor, nota = '' --> metricaParque() --> Ninguna (sin valor de retorno).
 * Entrada: clave, valor, nota = ''.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Ninguna; actualiza la tarjeta si existe.
 * -------------------- */
function metricaParque(clave, valor, nota = '') {
    const nodo = elemento('metrica-' + clave);
    if (!nodo) return;
    nodo.textContent = valor;
    elemento('nota-' + clave).textContent = nota;
}

/** --------------------
 * Diseño lógico: texto, estilo = '' --> chapaParque() --> span con la etiqueta de estado.
 * Entrada: texto, estilo = ''.
 * Salida: span con la etiqueta de estado.
 * Descripción: Devuelve chapa calculado a partir del estado y parámetros actuales.
 * -------------------- */
function chapaParque(texto, estilo = '') {
    const chapa = document.createElement('span');
    chapa.className = 'parque-badge ' + estilo;
    chapa.textContent = texto;
    return chapa;
}

/** --------------------
 * Diseño lógico: texto, accion --> accionParque() --> botón con su acción asociada.
 * Entrada: texto, accion.
 * Salida: botón con su acción asociada.
 * Descripción: Devuelve boton calculado a partir del estado y parámetros actuales.
 * -------------------- */
function accionParque(texto, accion) {
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'parque-texto-boton';
    boton.textContent = texto;
    boton.addEventListener('click', accion);
    return boton;
}

/** --------------------
 * Diseño lógico: titulo, contenido, etiqueta = 'Aceptar', confirmar = null --> dialogoParque() --> Ninguna (sin valor de retorno).
 * Entrada: titulo, contenido, etiqueta = 'Aceptar', confirmar = null.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Ninguna; abre el diálogo y gestiona su confirmación.
 * -------------------- */
function dialogoParque(titulo, contenido, etiqueta = 'Aceptar', confirmar = null) {
    const dialogo = elemento('detalle-parque');
    const aviso = elemento('aviso-detalle');
    const boton = elemento('confirmar-detalle');
    const cerrar = dialogo.querySelectorAll('[data-cerrar]');
    elemento('titulo-detalle').textContent = titulo;
    elemento('contenido-detalle').replaceChildren(...contenido);
    elemento('cancelar-detalle').hidden = !confirmar;
    aviso.hidden = true;
    boton.textContent = etiqueta;
    boton.classList.toggle('peligro', etiqueta.startsWith('Desactivar'));
    boton.onclick = async () => {
        if (!confirmar) { dialogo.close(); return; }
        boton.disabled = true;
        cerrar.forEach(control => { control.disabled = true; });
        aviso.hidden = true;
        try {
            await confirmar();
            dialogo.close();
        } catch (error) {
            aviso.textContent = error.message;
            aviso.hidden = false;
        } finally {
            boton.disabled = false;
            cerrar.forEach(control => { control.disabled = false; });
        }
    };
    dialogo.showModal();
}

/** --------------------
 * Diseño lógico: ninguna --> cargarEquipoParque() --> promesa del equipo; actualiza nombre del parque y contadores.
 * Entrada: ninguna.
 * Salida: promesa del equipo; actualiza nombre del parque y contadores.
 * Descripción: Promesa del equipo; actualiza nombre del parque y contadores.
 * -------------------- */
async function cargarEquipoParque() {
    try {
        const datos = await conSesion(() => logica.trabajadoresDelParque(Sesion.token()));
        elemento('parque').textContent = datos.parque;
        metricaParque('trabajadores', datos.trabajadores.length, 'Equipo del parque');
        metricaParque('cuentas', datos.trabajadores.filter(persona => persona.activo).length, 'Con acceso a la app');
        if (vistaParque === 'trabajadores') {
            TrabajadoresParque.mostrar(datos.trabajadores);
            metricaParque('asignacion', datos.trabajadores.filter(persona => persona.llavero).length, 'A trabajadores');
        }
        return datos;
    } catch (error) {
        const aviso = elemento('aviso-trabajadores');
        if (aviso) aviso.textContent = error.message;
        else mensaje(error.message, true);
        return null;
    }
}

(async () => {
    const usuario = await exigirPanel(['jefe_parque']);
    if (!usuario) {
        elemento('cargando-parque').textContent = 'Si el panel no se abre, actualiza la página para volver a comprobar la sesión.';
        return;
    }
    elemento('nombre-cuenta').textContent = usuario.nombre;
    elemento('parque').textContent = usuario.id_parque ? 'Parque ' + usuario.id_parque : '';
    if (vistaParque === 'inicio') {
        const hora = Number(new Intl.DateTimeFormat('es-ES', { hour: 'numeric', hourCycle: 'h23', timeZone: 'Europe/Madrid' }).format(new Date()));
        elemento('saludo').textContent = 'Hola, ' + usuario.nombre.split(' ')[0];
    }
    elemento('salir').addEventListener('click', cerrarSesion);
    for (const boton of document.querySelectorAll('[data-abrir]')) {
        boton.addEventListener('click', () => elemento(boton.dataset.abrir).showModal());
    }
    for (const boton of document.querySelectorAll('[data-cerrar]')) {
        boton.addEventListener('click', () => boton.closest('dialog').close());
    }
    elemento('detalle-parque').addEventListener('cancel', evento => {
        if (elemento('confirmar-detalle').disabled) evento.preventDefault();
    });
    elemento('cargando-parque').hidden = true;
    elemento('panel-parque').hidden = false;
    Asistente.montar(usuario);
    if (vistaParque === 'soporte') Soporte.montar(elemento('soporte'), false);
    if (vistaParque === 'trabajadores') {
        prepararFormularios();
        TrabajadoresParque.iniciar();
    }
    const equipo = cargarEquipoParque();
    if (['inicio', 'historial'].includes(vistaParque)) MedicionesParque.iniciar();
    if(vistaParque==='mapa'){const datos=await equipo;new EstadisticasPanel(elemento('seccion-estadisticas'),[{id_parque:usuario.id_parque,nombre:datos?.parque||'Mi parque'}]);}
    if(vistaParque==='rutas') RutasPanel.iniciar();
    if (['inicio', 'llaveros', 'actividad', 'trabajadores'].includes(vistaParque)) LlaverosParque.iniciar(usuario, equipo);
})();
