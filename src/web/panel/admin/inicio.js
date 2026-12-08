/*
 * Nombre: inicio.js (admin)
 * Descripción: Arranque del panel técnico de OZORA.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Comprueba la sesión y el rol (proveedor) y carga la bandeja de incidencias y el asistente.
 */
'use strict';

(async () => {
    const usuario = await exigirPanel(['proveedor']);
    if (!usuario) return;
    prepararCabecera(usuario, 'Panel técnico · OZORA');
    Asistente.montar(usuario);
    await Soporte.montar(elemento('soporte'), true);
    prepararFormularios();
})();
