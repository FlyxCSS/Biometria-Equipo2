/*
 * Nombre: trabajadores.js
 * Descripción: Gestiona el listado, registro y cambios de estado de trabajadores del parque autenticado.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Reactivación de cuentas y confirmación de cambios conservando las mediciones.
 */
'use strict';

const TrabajadoresParque = {
    trabajadores: [],

    /** --------------------
     * Diseño lógico: ninguna --> iniciar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Conecta búsqueda y alta de trabajadores con su formulario y carga inicial del parque.
     * -------------------- */
    iniciar() {
        elemento('form-alta').addEventListener('submit', TrabajadoresParque.registrar);
        elemento('buscar-trabajadores').addEventListener('input', () => TrabajadoresParque.mostrar());
        elemento('buscar-equipo').addEventListener('click', () => TrabajadoresParque.mostrar());
        elemento('alta-trabajador').addEventListener('close', () => {
            elemento('form-alta').reset();
            ocultarContrasenas(elemento('form-alta'));
            mensaje('', false, 'aviso-form-alta');
        });
    },

    /** --------------------
     * Diseño lógico: trabajadores = TrabajadoresParque.trabajadores --> mostrar() --> Ninguna (sin valor de retorno).
     * Entrada: trabajadores = TrabajadoresParque.trabajadores.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Filtra por nombre o correo y construye filas con vínculo, estado y acciones autorizadas.
     * -------------------- */
    mostrar(trabajadores = TrabajadoresParque.trabajadores) {
        TrabajadoresParque.trabajadores = trabajadores;
        const consulta = elemento('buscar-trabajadores').value.trim().toLocaleLowerCase('es-ES');
        const filas = elemento('filas-trabajadores');
        filas.replaceChildren();
        for (const persona of trabajadores) {
            if (!(persona.nombre + ' ' + persona.email).toLocaleLowerCase('es-ES').includes(consulta)) continue;
            filas.append(filaTabla([persona.nombre, persona.email, persona.llavero || 'Sin asignar',
                chapaParque(persona.activo ? 'Activo' : 'Inactivo', persona.activo ? '' : 'inactivo'),
                accionParque(persona.activo ? 'Desactivar' : 'Activar', () => TrabajadoresParque.desactivar(persona))]));
        }
        elemento('aviso-trabajadores').textContent = filas.childElementCount ? '' :
            consulta ? 'No hay trabajadores que coincidan con tu búsqueda.' : 'Todavía no hay trabajadores registrados.';
    },

    /** --------------------
     * Diseño lógico: evento --> registrar() --> Promesa sin valor de retorno.
     * Entrada: evento.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Abre el formulario de alta, evita envíos duplicados y registra el trabajador en el parque autenticado.
     * -------------------- */
    async registrar(evento) {
        const dialogo = elemento('alta-trabajador');
        const impedirCierre = /** Entrada: evento. Salida: Ninguna. Descripción: Evita cerrar el diálogo mientras el alta del trabajador está pendiente. */ cancelar => cancelar.preventDefault();
        dialogo.addEventListener('cancel', impedirCierre);
        const cerrar = dialogo.querySelectorAll('[data-cerrar]');
        cerrar.forEach(boton => { boton.disabled = true; });
        try {
            await ejecutarFormulario(evento, async () => {
                const correo = elemento('correo-trabajador').value;
                const datos = await conSesion(() => logica.registrarTrabajador(Sesion.token(), {
                    nombre: elemento('nombre-trabajador').value, correo,
                }));
                dialogo.close();
                mensaje(datos.mensaje || 'Trabajador registrado.');
                await cargarEquipoParque();
            });
        } finally {
            cerrar.forEach(boton => { boton.disabled = false; });
            dialogo.removeEventListener('cancel', impedirCierre);
        }
    },

    /** --------------------
     * Diseño lógico: persona --> desactivar() --> Ninguna (sin valor de retorno).
     * Entrada: persona.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Confirma la activación o desactivación, solicita el cambio remoto y refresca trabajadores e inventario.
     * -------------------- */
    desactivar(persona) {
        const activar = !persona.activo;
        dialogoParque(activar ? 'Activar trabajador' : 'Desactivar trabajador', [
            parrafo('¿' + (activar ? 'Activar' : 'Desactivar') + ' la cuenta de ' + persona.nombre + '?'),
            parrafo(activar ? 'Recuperará el acceso con sus credenciales. No se asignará ningún llavero automáticamente.' : 'Perderá el acceso a la app. Si tiene un llavero asignado, quedará disponible. Las mediciones se conservarán.', 'parque-nota'),
        ], activar ? 'Activar cuenta' : 'Desactivar cuenta', async () => {
            const datos = await conSesion(() => logica.desactivarTrabajadorDelParque(Sesion.token(), { id_usuario: persona.id_usuario, activo: activar }));
            await Promise.all([cargarEquipoParque(), LlaverosParque.cargar()]);
            mensaje(datos.mensaje);
        });
    },
};
