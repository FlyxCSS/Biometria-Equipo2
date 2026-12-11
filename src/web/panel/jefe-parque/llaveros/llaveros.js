
/*
 * Nombre: llaveros.js
 * Descripción: Carga el inventario del parque, distingue vinculado/disponible/inactivo y permite vincular o liberar trabajadores autorizados.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de llaveros con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
'use strict';

const LlaverosParque = {
    sensores: [],
    equipo: null,
    horas: 24,
    clave: '',

    /** --------------------
     * Diseño lógico: usuario, equipo --> iniciar() --> Valor devuelto: LlaverosParque.cargar().
     * Entrada: usuario, equipo.
     * Salida: Valor devuelto: LlaverosParque.cargar().
     * Descripción: Devuelve LlaverosParque.cargar() calculado a partir del estado y parámetros actuales.
     * -------------------- */
    iniciar(usuario, equipo) {
        LlaverosParque.equipo = equipo;
        LlaverosParque.clave = 'senda.inactividad.' + usuario.id_usuario;
        elemento('actualizar-sensores')?.addEventListener('click', LlaverosParque.cargar);
        elemento('buscar-llaveros')?.addEventListener('input', LlaverosParque.mostrar);
        if (vistaParque === 'actividad') {
            try {
                const horas = Number(localStorage.getItem(LlaverosParque.clave));
                if ([12, 24, 48, 72].includes(horas)) LlaverosParque.horas = horas;
            } catch { /* El valor por defecto sigue disponible. */ }
            const form = elemento('form-umbral');
            form.addEventListener('submit', evento => {
                evento.preventDefault();
                LlaverosParque.horas = Number(elemento('umbral-horas').value);
                try { localStorage.setItem(LlaverosParque.clave, String(LlaverosParque.horas)); } catch {}
                form.closest('dialog').close();
                LlaverosParque.mostrar();
            });
            elemento('dialogo-umbral').addEventListener('close', () => {
                elemento('umbral-horas').value = String(LlaverosParque.horas);
            });
        }
        return LlaverosParque.cargar();
    },

    /** --------------------
     * Diseño lógico: ninguna --> cargar() --> Promesa sin valor de retorno.
     * Entrada: ninguna.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Consulta el servidor y actualiza el listado de llaveros del parque.
     * -------------------- */
    async cargar() {
        const aviso = elemento('aviso-sensores');
        const boton = elemento('actualizar-sensores');
        if (boton) boton.disabled = true;
        if (aviso) aviso.textContent = 'Consultando llaveros…';
        try {
            const { llaveros } = await conSesion(() => logica.llaverosDelParque(Sesion.token()));
            LlaverosParque.sensores = llaveros;
            LlaverosParque.mostrar();
        } catch (error) {
            if (aviso) aviso.textContent = error.message;
            else mensaje(error.message, true);
        } finally {
            if (boton) boton.disabled = false;
        }
    },

    /** --------------------
     * Diseño lógico: ninguna --> mostrar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Aplica la búsqueda y construye las filas y acciones de llaveros del parque.
     * -------------------- */
    mostrar() {
        const sensores = LlaverosParque.sensores;
        const asignados = sensores.filter(sensor => sensor.id_usuario !== null).length;
        const disponibles = sensores.filter(sensor => sensor.activo && sensor.id_usuario === null).length;
        // Los desactivados (fuera de servicio) también cuentan en el total del parque: se indican para que cuadre.
        const desactivados = sensores.filter(sensor => !sensor.activo).length;
        metricaParque('asignacion', asignados + ' / ' + sensores.length,
            disponibles + ' disponibles' + (desactivados ? ' · ' + desactivados + (desactivados === 1 ? ' desactivado' : ' desactivados') : ''));
        metricaParque('inventario', sensores.length, 'Inventario del parque');
        metricaParque('asignados', asignados, 'A trabajadores');
        metricaParque('disponibles', disponibles, 'Sin trabajador');
        const filas = elemento('filas-sensores');
        if (!filas) return;
        filas.replaceChildren();
        const consulta = (elemento('buscar-llaveros')?.value || '').trim().toLocaleLowerCase('es-ES');
        const ahora = Date.now();
        const horas = LlaverosParque.horas;
        const totales = { recientes: 0, inactivos: 0, 'sin-mediciones': 0 };
        for (const sensor of sensores) {
            const llave = sensor.identificador_ble || sensor.id_llavero;
            if (!(llave + ' ' + sensor.id_llavero + ' ' + (sensor.trabajador || '')).toLocaleLowerCase('es-ES').includes(consulta)) continue;
            const trabajador = sensor.trabajador || 'Sin vincular';
            const recepcion = sensor.ultima_recepcion ? new Date(sensor.ultima_recepcion) : null;
            const fecha = recepcion ? fechaParque.format(recepcion) : '—';
            const valor = sensor.ultimo_valor == null ? '—' : valorParque(sensor.ultimo_valor, sensor.unidad)
                + (sensor.simulada ? ' · Simulada' : '');
            if (vistaParque === 'actividad') {
                const reciente = recepcion && ahora - recepcion.getTime() <= horas * 3600000;
                const clave = !recepcion ? 'sin-mediciones' : reciente ? 'recientes' : 'inactivos';
                const etiqueta = !recepcion ? 'Sin mediciones' : reciente ? 'Con mediciones' : 'Inactivo';
                totales[clave]++;
                filas.append(filaTabla([llave, trabajador, fecha, valor, chapaParque(etiqueta, !recepcion ? 'neutro' : reciente ? '' : 'inactivo')]));
                continue;
            }
            const asignado = sensor.id_usuario !== null;
            const estado = !sensor.activo ? 'Inactivo' : asignado ? 'Vinculado' : 'Disponible';
            const celdas = [llave, trabajador, chapaParque(estado, !sensor.activo ? 'inactivo' : asignado ? 'vinculado' : ''),
                vistaParque === 'inicio' && recepcion ? valor + ' · ' + fecha : fecha];
            if (vistaParque === 'llaveros') {
                const accion=asignado ? accionParque('Liberar',()=>LlaverosParque.liberar(sensor,llave)) : accionParque('Vincular',()=>LlaverosParque.asignar(sensor,llave));
                if(!asignado && !sensor.activo){accion.disabled=true;accion.title='Este llavero está inactivo y no se puede vincular.';}
                celdas.push(accion);
            }
            filas.append(filaTabla(celdas));
        }
        elemento('aviso-sensores').textContent = filas.childElementCount ? '' :
            consulta ? 'No hay llaveros que coincidan con tu búsqueda.' : 'Este parque todavía no tiene llaveros.';
        if (vistaParque === 'actividad') {
            elemento('abrir-umbral').textContent = 'Umbral: ' + horas + ' h';
            elemento('umbral-horas').value = String(horas);
            metricaParque('recientes', totales.recientes, 'En las últimas ' + horas + ' h');
            metricaParque('inactivos', totales.inactivos, 'Sin recepción reciente');
            metricaParque('sin-mediciones', totales['sin-mediciones'], 'Nunca han enviado datos');
        }
    },

    /** --------------------
     * Diseño lógico: sensor, llave --> liberar() --> Ninguna (sin valor de retorno).
     * Entrada: sensor, llave.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Confirma y solicita la liberación del llavero vinculado a un trabajador de llaveros del parque.
     * -------------------- */
    liberar(sensor, llave) {
        dialogoParque('Liberar llavero · ' + llave, [
            parrafo('¿Liberar el llavero de ' + (sensor.trabajador || 'este trabajador') + '?'),
            parrafo('Las mediciones anteriores se conservarán.', 'parque-nota'),
        ], 'Liberar llavero', async () => {
            const datos = await conSesion(() => logica.liberarLlaveroDelParque(Sesion.token(), {
                id_llavero: sensor.id_llavero, id_usuario: sensor.id_usuario,
            }));
            await LlaverosParque.cargar();
            mensaje(datos.mensaje);
        });
    },

    /** --------------------
     * Diseño lógico: sensor, llave --> asignar() --> Promesa sin valor de retorno.
     * Entrada: sensor, llave.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Ofrece trabajadores activos sin llavero y solicita la vinculación en llaveros del parque.
     * -------------------- */
    async asignar(sensor, llave) {
        const equipo = await LlaverosParque.equipo;
        if (!equipo || elemento('detalle-parque').open) return;
        const ocupados = new Set(LlaverosParque.sensores.map(sensor => sensor.id_usuario));
        const candidatos = equipo.trabajadores.filter(persona => persona.activo && !ocupados.has(persona.id_usuario));
        if (!candidatos.length) {
            dialogoParque('Vincular llavero · ' + llave, [parrafo('No hay trabajadores activos sin llavero.')]);
            return;
        }
        const etiqueta = document.createElement('label');
        etiqueta.textContent = 'Trabajador disponible';
        const selector = document.createElement('select');
        selector.append(new Option('Selecciona un trabajador', ''));
        for (const persona of candidatos) selector.append(new Option(persona.nombre, persona.id_usuario));
        etiqueta.append(selector);
        dialogoParque('Vincular llavero · ' + llave, [etiqueta,
            parrafo('Solo aparecen trabajadores de este parque que no tienen llavero.', 'parque-nota')], 'Vincular llavero', async () => {
            if (!selector.value) throw new Error('Selecciona un trabajador.');
            try {
                const datos = await conSesion(() => logica.asignarLlaveroDelParque(Sesion.token(), {
                    id_llavero: sensor.id_llavero, id_usuario: Number(selector.value),
                }));
                await LlaverosParque.cargar();
                mensaje(datos.mensaje);
            } catch (error) {
                if (error.status === 409) await LlaverosParque.cargar();
                throw error;
            }
        });
    },
};