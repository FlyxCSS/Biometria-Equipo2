/*
 * Nombre: MedicionAmbientalTest.java
 * Descripción: Verifica convierteAConcentracionPpm con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de MedicionAmbiental y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.model;
import org.junit.Test;
import static org.junit.Assert.*;
public class MedicionAmbientalTest {


    /** --------------------
     * Diseño lógico: ninguna --> convierteAConcentracionPpm() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «convierte aconcentracion ppm» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void convierteAConcentracionPpm() {
        MedicionAmbiental m = new MedicionAmbiental("S-001",2,38.99,-0.16,15f,"2026-11-02T22:00:00.000Z",7);
        assertEquals(0.002,m.convertirAPpm(),0.000001);
        assertEquals("O3",m.tipo);
        assertEquals(2,m.valorPpb);
    }
}
