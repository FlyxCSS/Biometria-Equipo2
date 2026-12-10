/*
 * Nombre: ExampleUnitTest.java
 * Descripción: Verifica addition_isCorrect con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de ExampleUnit y comprobación de sus errores y límites.
 */
package com.example.ozora.senda;

import org.junit.Test;

import static org.junit.Assert.*;

/**
 * Example local unit test, which will execute on the development machine (host).
 *
 * @see <a href="http://d.android.com/tools/testing">Testing documentation</a>
 */
public class ExampleUnitTest {

    /** --------------------
     * Diseño lógico: ninguna --> addition_isCorrect() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «addition is correct» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test
    public void addition_isCorrect() {
        assertEquals(4, 2 + 2);
    }
}
