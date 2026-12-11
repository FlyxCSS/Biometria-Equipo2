/*
 * Nombre: acceso.js
 * Descripción: Páginas de acceso comunes a todos los perfiles: iniciar sesión, recuperar y cambiar la contraseña inicial.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Lleva a cada rol a su panel, gestiona el enlace de recuperación y el primer cambio de contraseña.
 */
'use strict';



/** --------------------
 * Diseño lógico: usuario --> entrarEnPanel() --> Promesa sin valor de retorno.
 * Entrada: usuario.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Lleva al panel del rol o al cambio de contraseña inicial; el trabajador usa la app Android.
 * -------------------- */
async function entrarEnPanel(usuario) {
    if (usuario.debe_cambiar_contrasena) { location.replace(url('/acceso/cambiar-contrasena-inicial')); return; }
    if (PANELES[usuario.rol]) { location.replace(destinoTrasAcceso(usuario.rol)); return; }
    // Trabajador: su herramienta es la app. Se cierra la sesión web para no dejarla abierta.
    try { await logica.cerrarSesion(Sesion.token()); } catch { /* La sesión caduca sola. */ }
    Sesion.borrar();
    elemento('form-login').reset();
    mensaje('Tu cuenta es de trabajador: utiliza la app Android SENDA para vincular tu llavero y enviar las mediciones.', false, 'aviso-form-login');
}



/** --------------------
 * Diseño lógico: evento --> iniciarSesion() --> Promesa sin valor de retorno.
 * Entrada: evento.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Inicia sesión, guarda el token para las demás páginas y abre el panel del rol.
 * -------------------- */
async function iniciarSesion(evento) {
    await ejecutarFormulario(evento, async () => {
        const datos = await logica.iniciarSesion({ correo: elemento('correo').value, contrasena: elemento('contrasena').value });
        elemento('contrasena').value = '';
        Sesion.guardar(datos.token, datos.usuario);
        await entrarEnPanel(datos.usuario);
    });
}



/** --------------------
 * Diseño lógico: evento --> solicitarRecuperacion() --> Promesa sin valor de retorno.
 * Entrada: evento.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Envía el enlace de recuperación al correo si la cuenta existe.
 * -------------------- */
async function solicitarRecuperacion(evento) {
    await ejecutarFormulario(evento, async () => {
        const datos = await logica.solicitarRecuperacion({ correo: elemento('correo-recuperacion').value });
        mensaje(datos.mensaje, false, 'aviso-form-recuperacion');
    });
}



/** --------------------
 * Diseño lógico: token, evento --> restablecerContrasena() --> Promesa sin valor de retorno.
 * Entrada: token, evento.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Consume el enlace del correo con la nueva contraseña y vuelve al acceso.
 * -------------------- */
async function restablecerContrasena(token, evento) {
    await ejecutarFormulario(evento, async () => {
        const nueva = elemento('nueva').value;
        if (nueva !== elemento('repetir').value) throw new Error('Las contraseñas no coinciden.');
        const problema = problemaContrasena(nueva, '');
        if (problema) throw new Error(problema);
        const resultado=await logica.restablecerContrasena({ token, contrasena_nueva: nueva });
        mostrarContrasenaEstablecida(resultado.rol);
    });
}



/** --------------------
 * Diseño lógico: evento --> cambiarContrasenaInicial() --> Promesa sin valor de retorno.
 * Entrada: evento.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Cambia la contraseña inicial con la sesión abierta y pide un acceso nuevo.
 * -------------------- */
async function cambiarContrasenaInicial(evento) {
    await ejecutarFormulario(evento, async () => {
        const nueva = elemento('nueva-inicial').value;
        if (nueva !== elemento('repetir-inicial').value) throw new Error('Las contraseñas no coinciden.');
        const problema = problemaContrasena(nueva, Sesion.usuario()?.email || '');
        if (problema) throw new Error(problema);
        await conSesion(() => logica.cambiarContrasena(Sesion.token(), {
            contrasena_actual: elemento('actual-inicial').value, contrasena_nueva: nueva,
        }));
        irAlAcceso('Contraseña cambiada. Inicia sesión con la nueva contraseña.');
    });
}



/* Cada página de acceso carga este archivo; se activa la parte cuyo formulario existe. */
prepararFormularios();
const avisoPendiente = Sesion.tomarAviso();
if (avisoPendiente) mensaje(avisoPendiente);

if (elemento('form-login')) {
    const fragmento = new URLSearchParams(location.hash.slice(1));
    if (fragmento.has('token')) {
        // Enlace de los correos (…/acceso#token=…): se completa en la página de recuperación.
        location.replace(url('/acceso/recuperar-contrasena') + location.hash);
    } else {
        elemento('form-login').addEventListener('submit', iniciarSesion);
        elemento('form-login').addEventListener('invalid',()=>mensaje('Completa el correo y la contraseña con un formato válido.',true,'aviso-form-login'),true);
        // Con una sesión válida abierta en este navegador, se entra directamente en el panel.
        if (Sesion.token()) {
            logica.consultarSesion(Sesion.token()).then(d => { Sesion.guardar(Sesion.token(), d.usuario); return entrarEnPanel(d.usuario); })
                .catch(() => Sesion.borrar());
        }
    }
}

if (elemento('form-recuperacion')) {
    const fragmento = new URLSearchParams(location.hash.slice(1));
    const token = fragmento.get('token');
    if (token) {
        // El token sale de la barra de direcciones en cuanto se lee.
        history.replaceState(null, '', location.pathname);
        elemento('solicitar').hidden = true;
        elemento('restablecer').hidden = false;
        elemento('form-restablecer').addEventListener('submit', evento => restablecerContrasena(token, evento));
    } else {
        elemento('form-recuperacion').addEventListener('submit', solicitarRecuperacion);
    }
}

if (elemento('form-cambio-inicial')) {
    if (!Sesion.token()) irAlAcceso();
    elemento('form-cambio-inicial').addEventListener('submit', cambiarContrasenaInicial);
    elemento('salir-cambio').addEventListener('click', cerrarSesion);
}

/** --------------------
 * Diseño lógico: rol --> mostrarContrasenaEstablecida() --> Ninguna (sin valor de retorno).
 * Entrada: rol.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Pantalla de confirmación y acceso apropiado tras consumir el enlace.
 * -------------------- */
function mostrarContrasenaEstablecida(rol) {
    Sesion.borrar();
    const destino=elemento('restablecer');destino.replaceChildren();
    const titulo=document.createElement('h1');titulo.textContent='Contraseña establecida';
    const texto=parrafo(rol==='trabajador'?'Ya puedes iniciar sesión en la aplicación móvil SENDA con tu correo y la contraseña que acabas de establecer.':'Ya puedes volver al inicio de sesión y acceder con tu nueva contraseña.');
    const enlace=document.createElement('a');enlace.href=url('/acceso');enlace.className='volver-acceso-boton';enlace.textContent='Ir al inicio de sesión';
    destino.append(titulo,texto,enlace);mensaje('La contraseña se ha establecido correctamente.');
}
