'use strict';

const TrabajadoresParque = {
    trabajadores: [],

    iniciar() {
        elemento('form-alta').addEventListener('submit', TrabajadoresParque.registrar);
        elemento('buscar-trabajadores').addEventListener('input', () => TrabajadoresParque.mostrar());
        elemento('alta-trabajador').addEventListener('close', () => {
            elemento('form-alta').reset();
            ocultarContrasenas(elemento('form-alta'));
            mensaje('', false, 'aviso-form-alta');
        });
    },

    mostrar(trabajadores = TrabajadoresParque.trabajadores) {
        TrabajadoresParque.trabajadores = trabajadores;
        const consulta = elemento('buscar-trabajadores').value.trim().toLocaleLowerCase('es-ES');
        const filas = elemento('filas-trabajadores');
        filas.replaceChildren();
        for (const persona of trabajadores) {
            if (!(persona.nombre + ' ' + persona.email).toLocaleLowerCase('es-ES').includes(consulta)) continue;
            filas.append(filaTabla([persona.nombre, persona.email, persona.llavero || 'Sin asignar',
                chapaParque(persona.activo ? 'Activo' : 'Inactivo', persona.activo ? '' : 'inactivo'),
                persona.activo ? accionParque('Desactivar', () => TrabajadoresParque.desactivar(persona)) : '—']));
        }
        elemento('aviso-trabajadores').textContent = filas.childElementCount ? '' :
            consulta ? 'No hay trabajadores que coincidan con tu búsqueda.' : 'Todavía no hay trabajadores registrados.';
    },

    async registrar(evento) {
        const dialogo = elemento('alta-trabajador');
        const impedirCierre = cancelar => cancelar.preventDefault();
        dialogo.addEventListener('cancel', impedirCierre);
        const cerrar = dialogo.querySelectorAll('[data-cerrar]');
        cerrar.forEach(boton => { boton.disabled = true; });
        try {
            await ejecutarFormulario(evento, async () => {
                const correo = elemento('correo-trabajador').value;
                const contrasena = elemento('contrasena-trabajador').value;
                const problema = problemaContrasena(contrasena, correo);
                if (problema) throw new Error(problema);
                const datos = await conSesion(() => logica.registrarTrabajador(Sesion.token(), {
                    nombre: elemento('nombre-trabajador').value, correo, contrasena_inicial: contrasena,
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

    desactivar(persona) {
        dialogoParque('Desactivar trabajador', [
            parrafo('¿Desactivar la cuenta de ' + persona.nombre + '?'),
            parrafo('Perderá el acceso a la app. Si tiene un llavero asignado, quedará disponible. Las mediciones se conservarán.', 'parque-nota'),
        ], 'Desactivar cuenta', async () => {
            const datos = await conSesion(() => logica.desactivarTrabajadorDelParque(Sesion.token(), { id_usuario: persona.id_usuario }));
            await Promise.all([cargarEquipoParque(), LlaverosParque.cargar()]);
            mensaje(datos.mensaje);
        });
    },
};