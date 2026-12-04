/*
 * Nombre: trabajadores.js (jefe de parque)
 * Descripción: Alta de trabajadores del parque con contraseña inicial.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Crea la cuenta del trabajador; le llega un correo de bienvenida y cambia la contraseña en su primer acceso.
 */
'use strict';

const TrabajadoresParque = {
    iniciar() {
        elemento('form-alta').addEventListener('submit', TrabajadoresParque.registrar);
    },

    /** --------------------
     * Diseño lógico: evento: Dato --> registrar() -->
     * Descripción: Comprueba la contraseña inicial y crea la cuenta asociada al parque del jefe
     * -------------------- */
    async registrar(evento) {
        await ejecutarFormulario(evento, async () => {
            const contrasena = elemento('contrasena-trabajador').value;
            const problema = problemaContrasena(contrasena, elemento('correo-trabajador').value);
            if (problema) throw new Error(problema);
            const datos = await conSesion(() => logica.registrarTrabajador(Sesion.token(), {
                nombre: elemento('nombre-trabajador').value, correo: elemento('correo-trabajador').value, contrasena_inicial: contrasena,
            }));
            elemento('form-alta').reset();
            ocultarContrasenas(elemento('form-alta'));
            mensaje(datos.mensaje || 'Cuenta creada. El trabajador debe cambiar la contraseña inicial en su primer acceso.', false, 'aviso-form-alta');
        });
    },
};
