/*
 * Nombre: MedicionSink.java
 * Descripción: Define los callbacks que reciben mediciones preparadas, posiciones y descartes de captura.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de MedicionSink con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.integration;

import com.example.ozora.senda.model.MedicionAmbiental;

public interface MedicionSink {


    /** --------------------
     * Diseño lógico: MedicionAmbiental medicion --> enviar() --> Ninguna (sin retorno).
     * Entrada: MedicionAmbiental medicion.
     * Salida: Ninguna (sin retorno).
     * Descripción: Implementación futura: transmisión SOLO tras autorización y sesión válida.
     * -------------------- */
    void enviar(MedicionAmbiental medicion);
}
