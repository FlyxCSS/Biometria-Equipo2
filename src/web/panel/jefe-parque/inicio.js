/*
 * Nombre: inicio.js (jefe de parque)
 * Descripción: Arranque del panel del jefe de parque.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Comprueba la sesión y el rol y carga mediciones, trabajadores, llaveros, soporte y asistente.
 */
'use strict';

(async () => {
    const usuario = await exigirPanel(['jefe_parque']);
    if (!usuario) return;
    prepararCabecera(usuario, 'Panel del parque');
    Soporte.montar(elemento('soporte'), false);
    Asistente.montar(usuario);
    prepararFormularios();
    TrabajadoresParque.iniciar();
    await Promise.all([MedicionesParque.iniciar(usuario), LlaverosParque.iniciar()]);
})();
