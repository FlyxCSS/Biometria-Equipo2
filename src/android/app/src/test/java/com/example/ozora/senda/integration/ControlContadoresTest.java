/*
 * Nombre: ControlContadoresTest.java
 * Descripción: Verifica rechazaAnuncioInmediato, permiteVueltaYReinicio, separaDispositivos con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de ControlContadores y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.integration;
import org.junit.Test;
import static org.junit.Assert.*;
public class ControlContadoresTest {


    /** --------------------
     * Diseño lógico: ninguna --> rechazaAnuncioInmediato() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «rechaza anuncio inmediato» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void rechazaAnuncioInmediato() {
        ControlContadores c = new ControlContadores();
        assertTrue(c.aceptar("S-001", 12, 10000));
        assertFalse(c.aceptar("S-001", 12, 11000));
        assertTrue(c.aceptar("S-001", 13, 11000));
    }


    /** --------------------
     * Diseño lógico: ninguna --> permiteVueltaYReinicio() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «permite vuelta yreinicio» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void permiteVueltaYReinicio() {
        ControlContadores c = new ControlContadores();
        assertTrue(c.aceptar("S-001", 255, 10000));
        assertTrue(c.aceptar("S-001", 0, 15000));
        assertTrue(c.aceptar("S-001", 0, 20000));
        c.reiniciar();
        assertTrue(c.aceptar("S-001", 0, 21000));
    }


    /** --------------------
     * Diseño lógico: ninguna --> separaDispositivos() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «separa dispositivos» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void separaDispositivos() {
        ControlContadores c = new ControlContadores();
        assertTrue(c.aceptar("S-001", 1, 10000));
        assertTrue(c.aceptar("S-002", 1, 10001));
    }
}
