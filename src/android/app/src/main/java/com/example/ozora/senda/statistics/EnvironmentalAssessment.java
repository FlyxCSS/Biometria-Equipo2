/*
 * Nombre: EnvironmentalAssessment.java
 * Descripción: Clasifica el ozono de un recorrido y prepara un aviso orientativo de calidad ambiental.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de EnvironmentalAssessment con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.statistics;

public final class EnvironmentalAssessment {

    /** --------------------
     * Diseño lógico: int ppb, int threshold --> aviso() --> String.
     * Entrada: int ppb, int threshold.
     * Salida: String.
     * Descripción: Prepara el aviso orientativo a partir de las estadísticas ambientales del recorrido.
     * -------------------- */
    public static String aviso(int ppb, int threshold) {
        if (ppb < threshold) return "";
        return "Aviso orientativo · La última lectura alcanza el umbral configurado de " + threshold + " ppb.";
    }
}
