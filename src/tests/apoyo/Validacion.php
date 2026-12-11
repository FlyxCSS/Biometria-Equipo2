<?php
/*
 * Nombre: Validacion.php
 * Descripción: Ayuda a exigir el rechazo 422 de mediciones inválidas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos por responsabilidad, diagnóstico de fallos y ejecución reproducible.
 */

/** --------------------
 * Diseño lógico: array $lectura --> esperarRechazo() --> Ninguna (sin retorno).
 * Entrada: array $lectura.
 * Salida: Ninguna (sin retorno).
 * Descripción: Exige un ErrorDominio de validación.
 * -------------------- */
function esperarRechazo(array $lectura): void { rechazo(fn() => validarMedicion($lectura), 422); }
