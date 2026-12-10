/*
 * Nombre: LogicaFake.js
 * Descripción: Expone operaciones del negocio y encapsula su invocación remota.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Expone operaciones del negocio y encapsula su invocación remota.
 */
'use strict';

/** Proxy web de las operaciones públicas de LogicaNegocio.php. */
class LogicaFake {
    #base;

    /** Entrada: token y datos. Salida: resultado de la operación autorizada del servidor. */
    cambiarCuentaOrganizacion(token,datos) { return this.#pedir('/admin/organizaciones/cuenta','POST',token,datos); }
    actualizarOrganizacion(token,datos) { return this.#pedir('/admin/organizaciones/editar','POST',token,datos); }
    /** Entrada: token y datos. Salida: resultado de la operación autorizada del servidor. */
    eliminarOrganizacion(token,datos) { return this.#pedir('/admin/organizaciones/eliminar','POST',token,datos); }
    /** Entrada: token y datos. Salida: resultado de la operación autorizada del servidor. */
    actualizarJefeParqueOrganizacion(token,datos) { return this.#pedir('/organizacion/jefes-parque/editar','POST',token,datos); }
    /** Entrada: token y datos. Salida: resultado de la operación autorizada del servidor. */
    eliminarJefeParqueOrganizacion(token,datos) { return this.#pedir('/organizacion/jefes-parque/eliminar','POST',token,datos); }
    /** Entrada: token y datos. Salida: resultado de la operación autorizada del servidor. */
    guardabosquesOrganizacion(token,datos) { return this.#pedir('/organizacion/guardabosques','GET',token); }
    /** Entrada: token y datos. Salida: resultado de la operación autorizada del servidor. */
    guardarRecorrido(token,datos) { return this.#pedir('/recorridos','POST',token,datos); }
    /** Entrada: token y datos. Salida: resultado de la operación autorizada del servidor. */
    recorridosDelParque(token,datos) { return this.#pedir('/parque/rutas?'+new URLSearchParams(datos||{}),'GET',token); }
    /** Entrada: token e id. Salida: promesa con recorrido autorizado. */
    verRecorrido(token,id) { if(!Number.isSafeInteger(id)||id<1) return Promise.reject(new Error('Ruta inválida.')); return this.#pedir('/parque/rutas/'+id,'GET',token); }
    /** Administración: contexto autenticado proveedor; datos y validación en el negocio. */
    /** Entrada: token. Salida: resumen ambiental autorizado de la organización. */
    resumenOrganizacion(token) { return this.#pedir('/organizacion/resumen','GET',token); }
    organizacionesAdmin(token) { return this.#pedir('/admin/organizaciones', 'GET', token); }
    registrarOrganizacion(token, datos) { return this.#pedir('/admin/organizaciones', 'POST', token, datos); }
    llaverosAdmin(token) { return this.#pedir('/admin/llaveros', 'GET', token); }
    parquesOrganizacion(token) { return this.#pedir('/organizacion/parques', 'GET', token); }
    crearParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/parques', 'POST', token, datos); }
    actualizarParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/parques/editar', 'POST', token, datos); }
    eliminarParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/parques/eliminar', 'POST', token, datos); }
    cambiarCupoOrganizacion(token, datos) { return this.#pedir('/organizacion/llaveros/cupo', 'POST', token, datos); }
    jefesParqueOrganizacion(token) { return this.#pedir('/organizacion/jefes-parque', 'GET', token); }
    crearJefeParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/jefes-parque', 'POST', token, datos); }
    desactivarJefeParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/jefes-parque/desactivar', 'POST', token, datos); }
    registrarLlaveroAdmin(token, datos) { return this.#pedir('/admin/llaveros', 'POST', token, datos); }

    /** --------------------
     * Diseño lógico: rutaBase: Dato --> constructor() -->
     * Dato <--
     * Descripción: Construye LogicaFake. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    constructor(rutaBase = '') {
        this.#base = rutaBase;
    }


    /** --------------------
     * Diseño lógico: datos: Dato --> iniciarSesion() -->
     * Dato <--
     * Descripción: Iniciar Sesion. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    iniciarSesion(datos) {
        return this.#pedir('/sesiones', 'POST', '', datos);
    }


    /** --------------------
     * Diseño lógico: token: Text --> consultarSesion() -->
     * Dato <--
     * Descripción: Consultar Sesion. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    consultarSesion(token) {
        return this.#pedir('/sesiones/actual', 'GET', token);
    }


    /** --------------------
     * Diseño lógico: token: Text --> cerrarSesion() -->
     * Dato <--
     * Descripción: Cerrar Sesion. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    cerrarSesion(token) {
        return this.#pedir('/sesiones/actual', 'DELETE', token);
    }


    /** --------------------
     * Diseño lógico: token: Text, parque: Dato --> ultimaMedicion() -->
     * Dato <--
     * Descripción: Ultima Medicion. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    ultimaMedicion(token, parque) {
        if (!Number.isSafeInteger(parque) || parque <= 0 || parque > 999999999) {
            return Promise.reject(new Error('Identificador de parque inválido.'));
        }
        return this.#pedir('/parques/' + parque + '/mediciones/ultima', 'GET', token);
    }


    /** --------------------
     * Diseño lógico: token: Text, datos: Dato --> registrarTrabajador() -->
     * Dato <--
     * Descripción: Registrar Trabajador. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    registrarTrabajador(token, datos) {
        return this.#pedir('/trabajadores', 'POST', token, datos);
    }


    /** --------------------
     * Diseño lógico: token: Text, datos: Dato --> cambiarContrasena() -->
     * Dato <--
     * Descripción: Cambiar Contrasena. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    cambiarContrasena(token, datos) {
        return this.#pedir('/usuarios/actual/contrasena', 'POST', token, datos);
    }


    /** --------------------
     * Diseño lógico: datos: Dato --> solicitarRecuperacion() -->
     * Dato <--
     * Descripción: Solicitar Recuperacion. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    solicitarRecuperacion(datos) {
        return this.#pedir('/recuperaciones', 'POST', '', datos);
    }


    /** --------------------
     * Diseño lógico: datos: Dato --> restablecerContrasena() -->
     * Dato <--
     * Descripción: Restablecer Contrasena. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    restablecerContrasena(datos) {
        return this.#pedir('/recuperaciones/confirmacion', 'POST', '', datos);
    }


    /** --------------------
     * Diseño lógico: datos: Dato --> registrarSolicitud() -->
     * Dato <--
     * Descripción: Registrar Solicitud. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    registrarSolicitud(datos) {
        return this.#pedir('/solicitudes', 'POST', '', datos);
    }


    /** Soporte técnico: consultas del usuario (o todas, si es técnico), opcionalmente por estado. */
    listarHilos(token, estado = '') {
        return this.#pedir('/soporte/hilos' + (estado ? '?estado=' + encodeURIComponent(estado) : ''), 'GET', token);
    }


    /** Soporte técnico: abre una consulta nueva { asunto, mensaje }. */
    crearHilo(token, datos) {
        return this.#pedir('/soporte/hilos', 'POST', token, datos);
    }


    /** Soporte técnico: consulta con toda la conversación. */
    verHilo(token, id) {
        if (!Number.isSafeInteger(id) || id <= 0) return Promise.reject(new Error('Consulta no válida.'));
        return this.#pedir('/soporte/hilos/' + id, 'GET', token);
    }


    llaverosDelParque(token) {
        return this.#pedir('/parque/llaveros', 'GET', token);
    }

    liberarLlaveroDelParque(token, datos) {
        return this.#pedir('/parque/llaveros/liberar', 'POST', token, datos);
    }

    asignarLlaveroDelParque(token, datos) {
        return this.#pedir('/parque/llaveros/asignar', 'POST', token, datos);
    }

    trabajadoresDelParque(token) {
        return this.#pedir('/parque/trabajadores', 'GET', token);
    }

    desactivarTrabajadorDelParque(token, datos) {
        return this.#pedir('/parque/trabajadores/desactivar', 'POST', token, datos);
    }

    /** Entrada: token y filtros (desde, hasta, tipo, parques CSV). Salida: promesa de lecturas y estadísticas autorizadas. */
    historialDelParque(token, filtro) {
        return this.#pedir('/parque/mediciones?' + new URLSearchParams(filtro), 'GET', token);
    }

    /** Soporte técnico: añade una respuesta { texto }. */
    responderHilo(token, id, datos) {
        if (!Number.isSafeInteger(id) || id <= 0) return Promise.reject(new Error('Consulta no válida.'));
        return this.#pedir('/soporte/hilos/' + id + '/mensajes', 'POST', token, datos);
    }


    /** Soporte técnico (solo técnico): cierra o reabre { estado: 'cerrado' | 'abierto' }. */
    cambiarEstadoHilo(token, id, datos) {
        if (!Number.isSafeInteger(id) || id <= 0) return Promise.reject(new Error('Consulta no válida.'));
        return this.#pedir('/soporte/hilos/' + id + '/estado', 'POST', token, datos);
    }


    /** Asistente ambiental: { pregunta, historial: [{ rol: 'usuario'|'asistente', texto }] } → { respuesta, modo, fuentes }. */
    preguntarAsistente(token, datos) {
        return this.#pedir('/asistente', 'POST', token, datos, 90000);
    }


    /** --------------------
     * Diseño lógico: ruta: Text, metodo: Text, token: Text, datos: Dato --> #pedir() -->
     * Dato <--
     * Descripción: #pedir. Expone operaciones del negocio y encapsula su invocación remota
     * -------------------- */
    async #pedir(ruta, metodo, token, datos = null, espera = 15000) {
        const headers = { Accept: 'application/json' };
        if (token) headers.Authorization = 'Bearer ' + token;
        if (datos !== null) headers['Content-Type'] = 'application/json';
        let respuesta;
        try {
            respuesta = await fetch(this.#base + '/api/v1' + ruta, {
                method: metodo, headers, body: datos === null ? null : JSON.stringify(datos),
                cache: 'no-store', credentials: 'omit', signal: AbortSignal.timeout(espera),
            });
        } catch (causa) {
            throw new Error('No se ha podido contactar con el servidor. Comprueba la conexión antes de reintentar.');
        }
        let contenido;
        try { contenido = await respuesta.json(); }
        catch (causa) { throw new Error('El servidor no ha devuelto una respuesta válida.'); }
        if (!respuesta.ok || contenido.ok !== true) {
            const error = new Error(contenido.error?.mensaje || 'No se ha podido completar la operación.');
            error.status = respuesta.status;
            error.campos = contenido.error?.campos || {};
            throw error;
        }
        return contenido.data;
    }
}
