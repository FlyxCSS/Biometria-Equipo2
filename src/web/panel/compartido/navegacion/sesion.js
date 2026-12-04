/*
 * Nombre: sesion.js
 * Descripción: Sesión compartida entre las páginas de acceso y de los paneles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Guarda el token en sessionStorage (se borra al cerrar la pestaña), protege cada panel por rol y cierra sesión.
 */
'use strict';
const CLAVE_SESION = 'senda.sesion';
const CLAVE_AVISO = 'senda.aviso';

/** Panel de cada rol. El trabajador usa la app Android y no tiene panel web. */
const PANELES = { proveedor: '/panel/admin', organizacion: '/panel/organizacion', jefe_parque: '/panel/jefe-parque' };

const Sesion = {
    /** Sesión guardada { token, usuario } o null. sessionStorage puede fallar en modo privado: se trata como sin sesión. */
    leer() {
        try { return JSON.parse(sessionStorage.getItem(CLAVE_SESION) || 'null'); } catch { return null; }
    },
    guardar(token, usuario) {
        try { sessionStorage.setItem(CLAVE_SESION, JSON.stringify({ token, usuario })); } catch { /* Sin almacenamiento: solo esta página. */ }
    },
    borrar() {
        try { sessionStorage.removeItem(CLAVE_SESION); } catch { /* Nada que borrar. */ }
    },
    token() { return Sesion.leer()?.token || ''; },
    usuario() { return Sesion.leer()?.usuario || null; },
    /** Aviso de una sola vez para la siguiente página (por ejemplo, «Sesión cerrada.» en el acceso). */
    avisar(texto) {
        try { sessionStorage.setItem(CLAVE_AVISO, texto); } catch { /* Se pierde el aviso, no la operación. */ }
    },
    tomarAviso() {
        try { const texto = sessionStorage.getItem(CLAVE_AVISO); sessionStorage.removeItem(CLAVE_AVISO); return texto || ''; }
        catch { return ''; }
    },
};



/** --------------------
 * Diseño lógico: texto: Text --> irAlAcceso() -->
 * Descripción: Borra la sesión local y vuelve al inicio de sesión con un aviso
 * -------------------- */
function irAlAcceso(texto = '') {
    Sesion.borrar();
    if (texto) Sesion.avisar(texto);
    location.replace(url('/acceso'));
}



/** --------------------
 * Diseño lógico: operacion: Dato --> conSesion() -->
 * Dato <--
 * Descripción: Ejecuta una operación del proxy; si la sesión ha caducado (401), vuelve al acceso
 * -------------------- */
async function conSesion(operacion) {
    try {
        return await operacion();
    } catch (error) {
        if (error.status === 401) irAlAcceso('Tu sesión ha caducado. Inicia sesión de nuevo.');
        throw error;
    }
}



/** --------------------
 * Diseño lógico: rolesPermitidos: [Text] --> exigirPanel() -->
 * Dato <--
 * Descripción: Comprueba la sesión con el servidor y que el rol pueda ver esta página; si no, redirige
 * -------------------- */
async function exigirPanel(rolesPermitidos) {
    if (!Sesion.token()) { irAlAcceso(); return null; }
    let datos;
    try {
        datos = await conSesion(() => logica.consultarSesion(Sesion.token()));
    } catch {
        return null; // conSesion ya ha redirigido si la sesión no vale.
    }
    const usuario = datos.usuario;
    Sesion.guardar(Sesion.token(), usuario);
    if (usuario.debe_cambiar_contrasena) { location.replace(url('/acceso/cambiar-contrasena-inicial')); return null; }
    if (!rolesPermitidos.includes(usuario.rol)) {
        location.replace(url(PANELES[usuario.rol] || '/acceso'));
        return null;
    }
    return usuario;
}



/** --------------------
 * Diseño lógico: usuario: Dato, ceja: Text --> prepararCabecera() -->
 * Descripción: Saludo, parque y botón de cerrar sesión del panel
 * -------------------- */
function prepararCabecera(usuario, ceja) {
    elemento('ceja-panel').textContent = ceja;
    elemento('saludo').textContent = `Hola, ${usuario.nombre}.`;
    elemento('parque').textContent = usuario.id_parque ? `Parque ${usuario.id_parque}` : '';
    elemento('navegacion-privada').hidden = false;
    elemento('salir').addEventListener('click', cerrarSesion);
}



/** --------------------
 * Diseño lógico: cerrarSesion() -->
 * Descripción: Revoca la sesión en el servidor y vuelve al acceso; si falla, permite reintentar
 * -------------------- */
async function cerrarSesion() {
    const boton = elemento('salir');
    if (boton) boton.disabled = true;
    try {
        await logica.cerrarSesion(Sesion.token());
        irAlAcceso('Sesión cerrada.');
    } catch (error) {
        if (error.status === 401) { irAlAcceso('Sesión cerrada.'); return; }
        mensaje(error.message, true);
        if (boton) boton.disabled = false;
    }
}
