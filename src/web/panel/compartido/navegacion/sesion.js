/*
 * Nombre: sesion.js
 * Descripción: Sesión compartida entre las páginas de acceso y de los paneles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Guarda el token en localStorage (compartido entre pestañas; caduca en el servidor), protege cada panel por rol,
 *             vuelve a la página pedida tras iniciar sesión y cierra la sesión en todas las pestañas.
 */
'use strict';
const CLAVE_SESION = 'senda.sesion';
const CLAVE_AVISO = 'senda.aviso';
const CLAVE_VOLVER = 'senda.volver';

/** Panel de cada rol. El trabajador usa la app Android y no tiene panel web. */
const PANELES = { proveedor: '/panel/admin', organizacion: '/panel/organizacion', jefe_parque: '/panel/jefe-parque' };

const Sesion = {
    /** --------------------
     * Diseño lógico: ninguna --> leer() --> Valor devuelto: JSON.parse(sessionStorage.getItem(CLAVE_SESION) || 'null').
     * Entrada: ninguna.
     * Salida: Valor devuelto: JSON.parse(sessionStorage.getItem(CLAVE_SESION) || 'null').
     * Descripción: Sesión guardada { token, usuario } o null. sessionStorage puede fallar en modo privado: se trata como sin sesión.
     * -------------------- */
    leer() {
        try { return JSON.parse(localStorage.getItem(CLAVE_SESION) || 'null'); } catch { return null; }
    },
    /** --------------------
     * Diseño lógico: token, usuario --> guardar() --> Ninguna (sin valor de retorno).
     * Entrada: token, usuario.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Persiste la sesión cifrada y su fecha de caducidad en el almacenamiento privado.
     * -------------------- */
    guardar(token, usuario) {
        try { localStorage.setItem(CLAVE_SESION, JSON.stringify({ token, usuario })); } catch { /* Sin almacenamiento: solo esta página. */ }
    },
    /** --------------------
     * Diseño lógico: ninguna --> borrar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Elimina la sesión guardada en sessionStorage.
     * -------------------- */
    borrar() {
        try { localStorage.removeItem(CLAVE_SESION); } catch { /* Nada que borrar. */ }
    },
    /** --------------------
     * Diseño lógico: ninguna --> token() --> B: resultado de la condición evaluada.
     * Entrada: ninguna.
     * Salida: B: resultado de la condición evaluada.
     * Descripción: Devuelve el token de la sesión web o una cadena vacía si no existe.
     * -------------------- */
    token() { return Sesion.leer()?.token || ''; },
    /** --------------------
     * Diseño lógico: ninguna --> usuario() --> B: resultado de la condición evaluada.
     * Entrada: ninguna.
     * Salida: B: resultado de la condición evaluada.
     * Descripción: Devuelve la identidad guardada en la sesión web o null si falta.
     * -------------------- */
    usuario() { return Sesion.leer()?.usuario || null; },
    /** --------------------
     * Diseño lógico: texto --> avisar() --> Ninguna (sin valor de retorno).
     * Entrada: texto.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Aviso de una sola vez para la siguiente página (por ejemplo, «Sesión cerrada.» en el acceso).
     * -------------------- */
    avisar(texto) {
        try { sessionStorage.setItem(CLAVE_AVISO, texto); } catch { /* Se pierde el aviso, no la operación. */ }
    },
    /** --------------------
     * Diseño lógico: ninguna --> tomarAviso() --> B: resultado de la condición evaluada.
     * Entrada: ninguna.
     * Salida: B: resultado de la condición evaluada.
     * Descripción: Lee y elimina el aviso de una sola vez que debe mostrarse tras cambiar de página.
     * -------------------- */
    tomarAviso() {
        try { const texto = sessionStorage.getItem(CLAVE_AVISO); sessionStorage.removeItem(CLAVE_AVISO); return texto || ''; }
        catch { return ''; }
    },
};



/** --------------------
 * Diseño lógico: texto = '' --> irAlAcceso() --> Ninguna (sin valor de retorno).
 * Entrada: texto = ''.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Borra la sesión local y vuelve al inicio de sesión con un aviso.
 * -------------------- */
function irAlAcceso(texto = '') {
    Sesion.borrar();
    if (texto) Sesion.avisar(texto);
    // Recordar la página del panel que se quería abrir para volver a ella después de iniciar sesión.
    try {
        if (location.pathname.startsWith(url('/panel/'))) sessionStorage.setItem(CLAVE_VOLVER, location.pathname + location.search);
    } catch { /* Sin almacenamiento: se irá al inicio del panel. */ }
    location.replace(url('/acceso'));
}



/** --------------------
 * Diseño lógico: rol --> destinoTrasAcceso() --> Text.
 * Entrada: rol.
 * Salida: Text.
 * Descripción: Página recordada si pertenece al panel del rol; si no, el inicio de su panel.
 * -------------------- */
function destinoTrasAcceso(rol) {
    const inicio = url(PANELES[rol]);
    let volver = '';
    try { volver = sessionStorage.getItem(CLAVE_VOLVER) || ''; sessionStorage.removeItem(CLAVE_VOLVER); } catch { /* Sin almacenamiento. */ }
    const ruta = volver.split('?')[0];
    return ruta === inicio || ruta.startsWith(inicio + '/') ? volver : inicio;
}

// Cerrar sesión en una pestaña la cierra también en las demás abiertas del panel.
window.addEventListener('storage', evento => {
    if (evento.key === CLAVE_SESION && !evento.newValue && location.pathname.startsWith(url('/panel/'))) {
        location.replace(url('/acceso'));
    }
});



/** --------------------
 * Diseño lógico: operacion --> conSesion() --> Dato.
 * Entrada: operacion.
 * Salida: Dato.
 * Descripción: Ejecuta una operación del proxy; si la sesión ha caducado (401), vuelve al acceso.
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
 * Diseño lógico: rolesPermitidos --> exigirPanel() --> Dato.
 * Entrada: rolesPermitidos.
 * Salida: Dato.
 * Descripción: Comprueba la sesión con el servidor y que el rol pueda ver esta página; si no, redirige.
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
 * Diseño lógico: usuario, ceja --> prepararCabecera() --> Ninguna (sin valor de retorno).
 * Entrada: usuario, ceja.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Saludo, parque y botón de cerrar sesión del panel.
 * -------------------- */
function prepararCabecera(usuario, ceja) {
    elemento('ceja-panel').textContent = ceja;
    elemento('saludo').textContent = `Hola, ${usuario.nombre}.`;
    elemento('parque').textContent = usuario.id_parque ? `Parque ${usuario.id_parque}` : '';
    elemento('navegacion-privada').hidden = false;
    elemento('salir').addEventListener('click', cerrarSesion);
}



/** --------------------
 * Diseño lógico: ninguna --> cerrarSesion() --> Promesa sin valor de retorno.
 * Entrada: ninguna.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Revoca la sesión en el servidor y vuelve al acceso; si falla, permite reintentar.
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



/** --------------------
 * Diseño lógico: ninguna --> abrirCambioContrasena() --> Ninguna (sin valor de retorno).
 * Entrada: ninguna.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Diálogo para cambiar la contraseña propia desde cualquier panel. Al guardarla, el servidor
 *              cierra todas las sesiones de la cuenta y se vuelve al acceso para entrar con la nueva.
 * -------------------- */
function abrirCambioContrasena() {
    elemento('dialogo-contrasena')?.remove();
    const dialogo = document.createElement('dialog');
    dialogo.id = 'dialogo-contrasena';
    dialogo.className = 'dialogo-consulta';
    dialogo.setAttribute('aria-labelledby', 'titulo-cambio-contrasena');
    const formulario = document.createElement('form');
    formulario.id = 'form-cambiar-contrasena';
    const titulo = document.createElement('h2');
    titulo.id = 'titulo-cambio-contrasena';
    titulo.textContent = 'Cambiar contraseña';
    formulario.append(titulo, parrafo('Mínimo 12 caracteres, con mayúscula, minúscula, número y símbolo (! ? # . -). Al guardarla se cerrarán tus sesiones abiertas y volverás a entrar con la nueva.', 'nota'));
    const campos = [['actual', 'Contraseña actual', 'current-password'], ['nueva', 'Nueva contraseña', 'new-password'],
        ['repetir', 'Repetir nueva contraseña', 'new-password']];
    for (const [nombre, texto, autocompletar] of campos) {
        const etiqueta = document.createElement('label');
        etiqueta.htmlFor = `contrasena-${nombre}`;
        etiqueta.textContent = texto;
        const campo = document.createElement('input');
        Object.assign(campo, { id: `contrasena-${nombre}`, name: nombre, type: 'password', required: true, autocomplete: autocompletar });
        if (nombre !== 'actual') campo.minLength = 12;
        formulario.append(etiqueta, campo);
    }
    const pie = document.createElement('div');
    pie.className = 'parque-acciones';
    const cancelar = document.createElement('button');
    cancelar.type = 'button';
    cancelar.className = 'secundario';
    cancelar.textContent = 'Cancelar';
    cancelar.addEventListener('click', () => dialogo.close());
    const guardar = document.createElement('button');
    guardar.type = 'submit';
    guardar.textContent = 'Guardar contraseña';
    pie.append(cancelar, guardar);
    formulario.append(pie);
    dialogo.append(formulario);
    document.body.append(dialogo);
    prepararFormularios();
    formulario.addEventListener('submit', evento => ejecutarFormulario(evento, async () => {
        const nueva = elemento('contrasena-nueva').value;
        if (nueva !== elemento('contrasena-repetir').value) throw new Error('Las contraseñas nuevas no coinciden.');
        const problema = problemaContrasena(nueva, Sesion.usuario()?.email || '');
        if (problema) throw new Error(problema);
        await conSesion(() => logica.cambiarContrasena(Sesion.token(),
            { contrasena_actual: elemento('contrasena-actual').value, contrasena_nueva: nueva }));
        irAlAcceso('Contraseña cambiada. Inicia sesión con la nueva contraseña.');
    }));
    dialogo.addEventListener('close', () => dialogo.remove(), { once: true });
    dialogo.showModal();
    elemento('contrasena-actual').focus();
}

document.addEventListener('DOMContentLoaded', () => {
    elemento('cambiar-contrasena')?.addEventListener('click', abrirCambioContrasena);
});
