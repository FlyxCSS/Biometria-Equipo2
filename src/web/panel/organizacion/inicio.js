/*
 * Nombre: inicio.js (organización)
 * Descripción: Arranque del panel de la organización.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Comprueba la sesión y el rol y carga soporte técnico y asistente.
 */
'use strict';

(async () => {
    const usuario = await exigirPanel(['organizacion']);
    if (!usuario) return;
    prepararCabecera(usuario, 'Panel de la organización');
    Asistente.montar(usuario);
    await Soporte.montar(elemento('soporte'), false);
    prepararFormularios();
})();
