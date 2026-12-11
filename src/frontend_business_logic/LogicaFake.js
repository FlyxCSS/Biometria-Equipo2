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

    /** --------------------
     * Diseño lógico: token,datos --> cambiarCuentaOrganizacion() --> resultado de la operación autorizada del servidor.
     * Entrada: token,datos.
     * Salida: resultado de la operación autorizada del servidor.
     * Descripción: Invoca la operación remota /admin/organizaciones/cuenta y propaga su respuesta o error al llamador.
     * -------------------- */
    cambiarCuentaOrganizacion(token,datos) { return this.#pedir('/admin/organizaciones/cuenta','POST',token,datos); }
    /** --------------------
     * Diseño lógico: token,datos --> actualizarOrganizacion() --> Valor devuelto: this.#pedir('/admin/organizaciones/editar','POST',token,datos).
     * Entrada: token,datos.
     * Salida: Valor devuelto: this.#pedir('/admin/organizaciones/editar','POST',token,datos).
     * Descripción: Invoca la operación remota /admin/organizaciones/editar y propaga su respuesta o error al llamador.
     * -------------------- */
    actualizarOrganizacion(token,datos) { return this.#pedir('/admin/organizaciones/editar','POST',token,datos); }
    /** --------------------
     * Diseño lógico: token,datos --> eliminarOrganizacion() --> resultado de la operación autorizada del servidor.
     * Entrada: token,datos.
     * Salida: resultado de la operación autorizada del servidor.
     * Descripción: Invoca la operación remota /admin/organizaciones/eliminar y propaga su respuesta o error al llamador.
     * -------------------- */
    eliminarOrganizacion(token,datos) { return this.#pedir('/admin/organizaciones/eliminar','POST',token,datos); }
    /** --------------------
     * Diseño lógico: token,datos --> actualizarJefeParqueOrganizacion() --> resultado de la operación autorizada del servidor.
     * Entrada: token,datos.
     * Salida: resultado de la operación autorizada del servidor.
     * Descripción: Invoca la operación remota /organizacion/jefes-parque/editar y propaga su respuesta o error al llamador.
     * -------------------- */
    actualizarJefeParqueOrganizacion(token,datos) { return this.#pedir('/organizacion/jefes-parque/editar','POST',token,datos); }
    /** --------------------
     * Diseño lógico: token,datos --> eliminarJefeParqueOrganizacion() --> resultado de la operación autorizada del servidor.
     * Entrada: token,datos.
     * Salida: resultado de la operación autorizada del servidor.
     * Descripción: Invoca la operación remota /organizacion/jefes-parque/eliminar y propaga su respuesta o error al llamador.
     * -------------------- */
    eliminarJefeParqueOrganizacion(token,datos) { return this.#pedir('/organizacion/jefes-parque/eliminar','POST',token,datos); }
    /** --------------------
     * Diseño lógico: token,datos --> guardabosquesOrganizacion() --> resultado de la operación autorizada del servidor.
     * Entrada: token,datos.
     * Salida: resultado de la operación autorizada del servidor.
     * Descripción: Invoca la operación remota /organizacion/guardabosques y propaga su respuesta o error al llamador.
     * -------------------- */
    guardabosquesOrganizacion(token,datos) { return this.#pedir('/organizacion/guardabosques','GET',token); }
    /** --------------------
     * Diseño lógico: token,datos --> guardarRecorrido() --> resultado de la operación autorizada del servidor.
     * Entrada: token,datos.
     * Salida: resultado de la operación autorizada del servidor.
     * Descripción: Invoca la operación remota /recorridos y propaga su respuesta o error al llamador.
     * -------------------- */
    guardarRecorrido(token,datos) { return this.#pedir('/recorridos','POST',token,datos); }
    /** --------------------
     * Diseño lógico: token,datos --> recorridosDelParque() --> resultado de la operación autorizada del servidor.
     * Entrada: token,datos.
     * Salida: resultado de la operación autorizada del servidor.
     * Descripción: Invoca la operación remota /parque/rutas? y propaga su respuesta o error al llamador.
     * -------------------- */
    recorridosDelParque(token,datos) { return this.#pedir('/parque/rutas?'+new URLSearchParams(datos||{}),'GET',token); }
    /** --------------------
     * Diseño lógico: token,id --> verRecorrido() --> promesa con recorrido autorizado.
     * Entrada: token,id.
     * Salida: promesa con recorrido autorizado.
     * Descripción: Invoca la operación remota /parque/rutas/ y propaga su respuesta o error al llamador.
     * -------------------- */
    verRecorrido(token,id) { if(!Number.isSafeInteger(id)||id<1) return Promise.reject(new Error('Ruta inválida.')); return this.#pedir('/parque/rutas/'+id,'GET',token); }
    /** Administración: contexto autenticado proveedor; datos y validación en el negocio. */
    /** --------------------
     * Diseño lógico: token --> resumenOrganizacion() --> resumen ambiental autorizado de la organización.
     * Entrada: token.
     * Salida: resumen ambiental autorizado de la organización.
     * Descripción: Invoca la operación remota /organizacion/resumen y propaga su respuesta o error al llamador.
     * -------------------- */
    resumenOrganizacion(token) { return this.#pedir('/organizacion/resumen','GET',token); }
    /** --------------------
     * Diseño lógico: token --> organizacionesAdmin() --> Valor devuelto: this.#pedir('/admin/organizaciones', 'GET', token).
     * Entrada: token.
     * Salida: Valor devuelto: this.#pedir('/admin/organizaciones', 'GET', token).
     * Descripción: Invoca la operación remota /admin/organizaciones y propaga su respuesta o error al llamador.
     * -------------------- */
    organizacionesAdmin(token) { return this.#pedir('/admin/organizaciones', 'GET', token); }
    /** --------------------
     * Diseño lógico: token, datos --> registrarOrganizacion() --> Valor devuelto: this.#pedir('/admin/organizaciones', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/admin/organizaciones', 'POST', token, datos).
     * Descripción: Invoca la operación remota /admin/organizaciones y propaga su respuesta o error al llamador.
     * -------------------- */
    registrarOrganizacion(token, datos) { return this.#pedir('/admin/organizaciones', 'POST', token, datos); }
    /** --------------------
     * Diseño lógico: token --> llaverosAdmin() --> Valor devuelto: this.#pedir('/admin/llaveros', 'GET', token).
     * Entrada: token.
     * Salida: Valor devuelto: this.#pedir('/admin/llaveros', 'GET', token).
     * Descripción: Invoca la operación remota /admin/llaveros y propaga su respuesta o error al llamador.
     * -------------------- */
    llaverosAdmin(token) { return this.#pedir('/admin/llaveros', 'GET', token); }
    /** --------------------
     * Diseño lógico: token --> parquesOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/parques', 'GET', token).
     * Entrada: token.
     * Salida: Valor devuelto: this.#pedir('/organizacion/parques', 'GET', token).
     * Descripción: Invoca la operación remota /organizacion/parques y propaga su respuesta o error al llamador.
     * -------------------- */
    parquesOrganizacion(token) { return this.#pedir('/organizacion/parques', 'GET', token); }
    /** --------------------
     * Diseño lógico: token, datos --> crearParqueOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/parques', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/organizacion/parques', 'POST', token, datos).
     * Descripción: Invoca la operación remota /organizacion/parques y propaga su respuesta o error al llamador.
     * -------------------- */
    crearParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/parques', 'POST', token, datos); }
    /** --------------------
     * Diseño lógico: token, datos --> actualizarParqueOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/parques/editar', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/organizacion/parques/editar', 'POST', token, datos).
     * Descripción: Invoca la operación remota /organizacion/parques/editar y propaga su respuesta o error al llamador.
     * -------------------- */
    actualizarParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/parques/editar', 'POST', token, datos); }
    /** --------------------
     * Diseño lógico: token, datos --> eliminarParqueOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/parques/eliminar', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/organizacion/parques/eliminar', 'POST', token, datos).
     * Descripción: Invoca la operación remota /organizacion/parques/eliminar y propaga su respuesta o error al llamador.
     * -------------------- */
    eliminarParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/parques/eliminar', 'POST', token, datos); }
    /** --------------------
     * Diseño lógico: token, datos --> cambiarCupoOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/llaveros/cupo', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/organizacion/llaveros/cupo', 'POST', token, datos).
     * Descripción: Invoca la operación remota /organizacion/llaveros/cupo y propaga su respuesta o error al llamador.
     * -------------------- */
    cambiarCupoOrganizacion(token, datos) { return this.#pedir('/organizacion/llaveros/cupo', 'POST', token, datos); }
    /** --------------------
     * Diseño lógico: token --> jefesParqueOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/jefes-parque', 'GET', token).
     * Entrada: token.
     * Salida: Valor devuelto: this.#pedir('/organizacion/jefes-parque', 'GET', token).
     * Descripción: Invoca la operación remota /organizacion/jefes-parque y propaga su respuesta o error al llamador.
     * -------------------- */
    jefesParqueOrganizacion(token) { return this.#pedir('/organizacion/jefes-parque', 'GET', token); }
    /** --------------------
     * Diseño lógico: token, datos --> crearJefeParqueOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/jefes-parque', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/organizacion/jefes-parque', 'POST', token, datos).
     * Descripción: Invoca la operación remota /organizacion/jefes-parque y propaga su respuesta o error al llamador.
     * -------------------- */
    crearJefeParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/jefes-parque', 'POST', token, datos); }
    /** --------------------
     * Diseño lógico: token, datos --> desactivarJefeParqueOrganizacion() --> Valor devuelto: this.#pedir('/organizacion/jefes-parque/desactivar', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/organizacion/jefes-parque/desactivar', 'POST', token, datos).
     * Descripción: Invoca la operación remota /organizacion/jefes-parque/desactivar y propaga su respuesta o error al llamador.
     * -------------------- */
    desactivarJefeParqueOrganizacion(token, datos) { return this.#pedir('/organizacion/jefes-parque/desactivar', 'POST', token, datos); }
    /** --------------------
     * Diseño lógico: token, datos --> registrarLlaveroAdmin() --> Valor devuelto: this.#pedir('/admin/llaveros', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/admin/llaveros', 'POST', token, datos).
     * Descripción: Invoca la operación remota /admin/llaveros y propaga su respuesta o error al llamador.
     * -------------------- */
    registrarLlaveroAdmin(token, datos) { return this.#pedir('/admin/llaveros', 'POST', token, datos); }

    /** --------------------
     * Diseño lógico: token --> suscripcionOrganizacion() --> Promesa con estado, importe y facturas.
     * Entrada: token.
     * Salida: Promesa con estado, importe y facturas de la organización.
     * Descripción: Consulta la suscripción anual de la propia organización.
     * -------------------- */
    suscripcionOrganizacion(token) { return this.#pedir('/organizacion/suscripcion', 'GET', token); }

    /** --------------------
     * Diseño lógico: token, datos --> pagarSuscripcion() --> Promesa con recibo y factura.
     * Entrada: token, datos (titular, numero, caducidad, cvc de una tarjeta de prueba).
     * Salida: Promesa con recibo, factura y periodo pagado.
     * Descripción: Pasarela simulada: solo acepta tarjetas de prueba.
     * -------------------- */
    pagarSuscripcion(token, datos) { return this.#pedir('/organizacion/suscripcion/pagos', 'POST', token, datos); }

    /** --------------------
     * Diseño lógico: token --> suscripcionesAdmin() --> Promesa con organizaciones, métricas y facturas.
     * Entrada: token.
     * Salida: Promesa con el estado de cobro de todas las organizaciones.
     * Descripción: Gestión de suscripciones del proveedor.
     * -------------------- */
    suscripcionesAdmin(token) { return this.#pedir('/admin/suscripciones', 'GET', token); }

    /** --------------------
     * Diseño lógico: token, id, tipo --> descargarDocumento() --> Promesa con {nombre, blob}.
     * Entrada: token, id de factura y tipo (factura|recibo).
     * Salida: Promesa con el PDF.
     * Descripción: Descarga el PDF con la sesión en la cabecera (sin exponer el token en la URL).
     * -------------------- */
    async descargarDocumento(token, id, tipo) {
        if (!Number.isSafeInteger(id) || id < 1 || !['factura', 'recibo'].includes(tipo)) throw new Error('Documento no válido.');
        let r;
        try { r = await fetch(this.#base + '/api/v1/facturas/' + id + '/' + tipo + '.pdf', { headers: { Authorization: 'Bearer ' + token }, cache: 'no-store', credentials: 'omit', signal: AbortSignal.timeout(15000) }); }
        catch { throw new Error('No se ha podido contactar con el servidor. Comprueba la conexión antes de reintentar.'); }
        if (!r.ok || !(r.headers.get('Content-Type') || '').startsWith('application/pdf')) {
            let texto = 'No se ha podido descargar el documento.';
            try { texto = (await r.json()).error?.mensaje || texto; } catch { /* respuesta sin JSON */ }
            const error = new Error(texto); error.status = r.status; throw error;
        }
        const nombre = /filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || '')?.[1] || tipo + '.pdf';
        return { nombre, blob: await r.blob() };
    }

    /** --------------------
     * Diseño lógico: rutaBase = '' --> constructor() --> Dato.
     * Entrada: rutaBase = ''.
     * Salida: Dato.
     * Descripción: Construye la instancia con las dependencias recibidas y prepara su estado inicial.
     * -------------------- */
    constructor(rutaBase = '') {
        this.#base = rutaBase;
    }


    /** --------------------
     * Diseño lógico: datos --> iniciarSesion() --> Dato.
     * Entrada: datos.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /sesiones y propaga su respuesta o error al llamador.
     * -------------------- */
    iniciarSesion(datos) {
        return this.#pedir('/sesiones', 'POST', '', datos);
    }


    /** --------------------
     * Diseño lógico: token --> consultarSesion() --> Dato.
     * Entrada: token.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /sesiones/actual y propaga su respuesta o error al llamador.
     * -------------------- */
    consultarSesion(token) {
        return this.#pedir('/sesiones/actual', 'GET', token);
    }


    /** --------------------
     * Diseño lógico: token --> cerrarSesion() --> Dato.
     * Entrada: token.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /sesiones/actual y propaga su respuesta o error al llamador.
     * -------------------- */
    cerrarSesion(token) {
        return this.#pedir('/sesiones/actual', 'DELETE', token);
    }


    /** --------------------
     * Diseño lógico: token, parque --> ultimaMedicion() --> Dato.
     * Entrada: token, parque.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /parques/ y propaga su respuesta o error al llamador.
     * -------------------- */
    ultimaMedicion(token, parque) {
        if (!Number.isSafeInteger(parque) || parque <= 0 || parque > 999999999) {
            return Promise.reject(new Error('Identificador de parque inválido.'));
        }
        return this.#pedir('/parques/' + parque + '/mediciones/ultima', 'GET', token);
    }


    /** --------------------
     * Diseño lógico: token, datos --> registrarTrabajador() --> Dato.
     * Entrada: token, datos.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /trabajadores y propaga su respuesta o error al llamador.
     * -------------------- */
    registrarTrabajador(token, datos) {
        return this.#pedir('/trabajadores', 'POST', token, datos);
    }


    /** --------------------
     * Diseño lógico: token, datos --> cambiarContrasena() --> Dato.
     * Entrada: token, datos.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /usuarios/actual/contrasena y propaga su respuesta o error al llamador.
     * -------------------- */
    cambiarContrasena(token, datos) {
        return this.#pedir('/usuarios/actual/contrasena', 'POST', token, datos);
    }


    /** --------------------
     * Diseño lógico: datos --> solicitarRecuperacion() --> Dato.
     * Entrada: datos.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /recuperaciones y propaga su respuesta o error al llamador.
     * -------------------- */
    solicitarRecuperacion(datos) {
        return this.#pedir('/recuperaciones', 'POST', '', datos);
    }


    /** --------------------
     * Diseño lógico: datos --> restablecerContrasena() --> Dato.
     * Entrada: datos.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /recuperaciones/confirmacion y propaga su respuesta o error al llamador.
     * -------------------- */
    restablecerContrasena(datos) {
        return this.#pedir('/recuperaciones/confirmacion', 'POST', '', datos);
    }


    /** --------------------
     * Diseño lógico: datos --> registrarSolicitud() --> Dato.
     * Entrada: datos.
     * Salida: Dato.
     * Descripción: Invoca la operación remota /solicitudes y propaga su respuesta o error al llamador.
     * -------------------- */
    registrarSolicitud(datos) {
        return this.#pedir('/solicitudes', 'POST', '', datos);
    }


    /** --------------------
     * Diseño lógico: token, estado = '' --> listarHilos() --> Valor devuelto: this.#pedir('/soporte/hilos' + (estado ? '?estado=' + encodeURIComponent(estado) : ''), 'GET', token).
     * Entrada: token, estado = ''.
     * Salida: Valor devuelto: this.#pedir('/soporte/hilos' + (estado ? '?estado=' + encodeURIComponent(estado) : ''), 'GET', token).
     * Descripción: Soporte técnico: consultas del usuario (o todas, si es técnico), opcionalmente por estado.
     * -------------------- */
    listarHilos(token, estado = '') {
        return this.#pedir('/soporte/hilos' + (estado ? '?estado=' + encodeURIComponent(estado) : ''), 'GET', token);
    }


    /** --------------------
     * Diseño lógico: token, datos --> crearHilo() --> Valor devuelto: this.#pedir('/soporte/hilos', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/soporte/hilos', 'POST', token, datos).
     * Descripción: Soporte técnico: abre una consulta nueva { asunto, mensaje }.
     * -------------------- */
    crearHilo(token, datos) {
        return this.#pedir('/soporte/hilos', 'POST', token, datos);
    }


    /** --------------------
     * Diseño lógico: token, id --> verHilo() --> Valor devuelto: Promise.reject(new Error('Consulta no válida.')).
     * Entrada: token, id.
     * Salida: Valor devuelto: Promise.reject(new Error('Consulta no válida.')).
     * Descripción: Soporte técnico: consulta con toda la conversación.
     * -------------------- */
    verHilo(token, id) {
        if (!Number.isSafeInteger(id) || id <= 0) return Promise.reject(new Error('Consulta no válida.'));
        return this.#pedir('/soporte/hilos/' + id, 'GET', token);
    }


    /** --------------------
     * Diseño lógico: token --> llaverosDelParque() --> Valor devuelto: this.#pedir('/parque/llaveros', 'GET', token).
     * Entrada: token.
     * Salida: Valor devuelto: this.#pedir('/parque/llaveros', 'GET', token).
     * Descripción: Invoca la operación remota /parque/llaveros y propaga su respuesta o error al llamador.
     * -------------------- */
    llaverosDelParque(token) {
        return this.#pedir('/parque/llaveros', 'GET', token);
    }

    /** --------------------
     * Diseño lógico: token, datos --> liberarLlaveroDelParque() --> Valor devuelto: this.#pedir('/parque/llaveros/liberar', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/parque/llaveros/liberar', 'POST', token, datos).
     * Descripción: Invoca la operación remota /parque/llaveros/liberar y propaga su respuesta o error al llamador.
     * -------------------- */
    liberarLlaveroDelParque(token, datos) {
        return this.#pedir('/parque/llaveros/liberar', 'POST', token, datos);
    }

    /** --------------------
     * Diseño lógico: token, datos --> asignarLlaveroDelParque() --> Valor devuelto: this.#pedir('/parque/llaveros/asignar', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/parque/llaveros/asignar', 'POST', token, datos).
     * Descripción: Invoca la operación remota /parque/llaveros/asignar y propaga su respuesta o error al llamador.
     * -------------------- */
    asignarLlaveroDelParque(token, datos) {
        return this.#pedir('/parque/llaveros/asignar', 'POST', token, datos);
    }

    /** --------------------
     * Diseño lógico: token --> trabajadoresDelParque() --> Valor devuelto: this.#pedir('/parque/trabajadores', 'GET', token).
     * Entrada: token.
     * Salida: Valor devuelto: this.#pedir('/parque/trabajadores', 'GET', token).
     * Descripción: Invoca la operación remota /parque/trabajadores y propaga su respuesta o error al llamador.
     * -------------------- */
    trabajadoresDelParque(token) {
        return this.#pedir('/parque/trabajadores', 'GET', token);
    }

    /** --------------------
     * Diseño lógico: token, datos --> desactivarTrabajadorDelParque() --> Valor devuelto: this.#pedir('/parque/trabajadores/desactivar', 'POST', token, datos).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/parque/trabajadores/desactivar', 'POST', token, datos).
     * Descripción: Invoca la operación remota /parque/trabajadores/desactivar y propaga su respuesta o error al llamador.
     * -------------------- */
    desactivarTrabajadorDelParque(token, datos) {
        return this.#pedir('/parque/trabajadores/desactivar', 'POST', token, datos);
    }

    /** --------------------
     * Diseño lógico: token, filtro --> historialDelParque() --> promesa de lecturas y estadísticas autorizadas.
     * Entrada: token, filtro.
     * Salida: promesa de lecturas y estadísticas autorizadas.
     * Descripción: Invoca la operación remota /parque/mediciones? y propaga su respuesta o error al llamador.
     * -------------------- */
    historialDelParque(token, filtro) {
        return this.#pedir('/parque/mediciones?' + new URLSearchParams(filtro), 'GET', token);
    }

    /** --------------------
     * Diseño lógico: token, id, datos --> responderHilo() --> Valor devuelto: Promise.reject(new Error('Consulta no válida.')).
     * Entrada: token, id, datos.
     * Salida: Valor devuelto: Promise.reject(new Error('Consulta no válida.')).
     * Descripción: Soporte técnico: añade una respuesta { texto }.
     * -------------------- */
    responderHilo(token, id, datos) {
        if (!Number.isSafeInteger(id) || id <= 0) return Promise.reject(new Error('Consulta no válida.'));
        return this.#pedir('/soporte/hilos/' + id + '/mensajes', 'POST', token, datos);
    }


    /** --------------------
     * Diseño lógico: token, id, datos --> cambiarEstadoHilo() --> Valor devuelto: Promise.reject(new Error('Consulta no válida.')).
     * Entrada: token, id, datos.
     * Salida: Valor devuelto: Promise.reject(new Error('Consulta no válida.')).
     * Descripción: Soporte técnico (solo técnico): cierra o reabre { estado: 'cerrado' | 'abierto' }.
     * -------------------- */
    cambiarEstadoHilo(token, id, datos) {
        if (!Number.isSafeInteger(id) || id <= 0) return Promise.reject(new Error('Consulta no válida.'));
        return this.#pedir('/soporte/hilos/' + id + '/estado', 'POST', token, datos);
    }


    /** --------------------
     * Diseño lógico: token, datos --> preguntarAsistente() --> Valor devuelto: this.#pedir('/asistente', 'POST', token, datos, 90000).
     * Entrada: token, datos.
     * Salida: Valor devuelto: this.#pedir('/asistente', 'POST', token, datos, 90000).
     * Descripción: Asistente ambiental: { pregunta, historial: [{ rol: 'usuario'|'asistente', texto }] } → { respuesta, modo, fuentes }.
     * -------------------- */
    preguntarAsistente(token, datos) {
        return this.#pedir('/asistente', 'POST', token, datos, 90000);
    }


    /** --------------------
     * Diseño lógico: ruta, metodo, token, datos = null, espera = 15000 --> #pedir() --> Dato.
     * Entrada: ruta, metodo, token, datos = null, espera = 15000.
     * Salida: Dato.
     * Descripción: Devuelve contenido.data calculado a partir del estado y parámetros actuales.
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
