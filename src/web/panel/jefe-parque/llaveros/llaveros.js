/*
 * Nombre: llaveros.js (jefe de parque)
 * Descripción: Sensores (llaveros) del parque: estado, trabajador asignado y liberación.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Lista los llaveros del parque y permite liberar uno asignado para otro trabajador.
 */
'use strict';

const LlaverosParque = {
    iniciar() {
        elemento('actualizar-sensores').addEventListener('click', LlaverosParque.cargar);
        return LlaverosParque.cargar();
    },

    /** Lista los llaveros con su estado y un botón de liberar si están asignados. */
    async cargar() {
        const aviso = elemento('aviso-sensores');
        const actualizar = elemento('actualizar-sensores');
        const filas = elemento('filas-sensores');
        actualizar.disabled = true;
        filas.replaceChildren();
        aviso.textContent = 'Consultando sensores…';
        try {
            const { llaveros } = await conSesion(() => logica.llaverosDelParque(Sesion.token()));
            for (const sensor of llaveros) {
                let accion = '—';
                if (sensor.id_usuario !== null) {
                    accion = document.createElement('button');
                    accion.type = 'button';
                    accion.className = 'secundario';
                    accion.textContent = 'Liberar';
                    accion.setAttribute('aria-label', 'Liberar sensor ' + sensor.id_llavero);
                    accion.addEventListener('click', () => LlaverosParque.liberar(sensor, accion));
                }
                const estado = !sensor.activo ? 'Inactivo' : sensor.id_usuario === null ? 'Disponible' : 'Asignado';
                filas.append(filaTabla([sensor.id_llavero, estado, sensor.trabajador ?? '—', accion]));
            }
            aviso.textContent = llaveros.length ? '' : 'Este parque aún no tiene sensores.';
        } catch (error) {
            aviso.textContent = error.message;
        } finally {
            actualizar.disabled = false;
        }
    },

    /** Libera un llavero asignado tras confirmarlo. */
    async liberar(sensor, boton) {
        if (!window.confirm('¿Liberar el sensor ' + sensor.id_llavero + '?')) return;
        boton.disabled = true;
        try {
            const { mensaje: confirmacion } = await conSesion(() => logica.liberarLlaveroDelParque(Sesion.token(), {
                id_llavero: sensor.id_llavero, id_usuario: sensor.id_usuario,
            }));
            await LlaverosParque.cargar();
            mensaje(confirmacion);
        } catch (error) {
            elemento('aviso-sensores').textContent = error.message;
        } finally {
            boton.disabled = false;
        }
    },
};
