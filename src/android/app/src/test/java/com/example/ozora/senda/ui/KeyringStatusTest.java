/*
 * Nombre: KeyringStatusTest.java
 * Descripción: Verifica requiereRecorridoYAnuncioDelServicioActual, elSilencioCaducaEnElLimiteYDescartaRelojesIncompatibles con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de KeyringStatus y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.ui;
import org.junit.Test;
import static org.junit.Assert.*;
public class KeyringStatusTest {

    /** --------------------
     * Diseño lógico: ninguna --> requiereRecorridoYAnuncioDelServicioActual() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «requiere recorrido yanuncio del servicio actual» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void requiereRecorridoYAnuncioDelServicioActual() {
        assertTrue(KeyringStatus.receiving(true, 7, 7, 1000, 1500, 20));
        assertFalse(KeyringStatus.receiving(false, 7, 7, 1000, 1500, 20));
        assertFalse(KeyringStatus.receiving(true, 7, 8, 1000, 1500, 20));
        assertFalse(KeyringStatus.receiving(true, 7, 7, 0, 1500, 20));
        assertFalse(KeyringStatus.receiving(true, 0, 0, 1000, 1500, 20));
    }

    /** --------------------
     * Diseño lógico: ninguna --> elSilencioCaducaEnElLimiteYDescartaRelojesIncompatibles() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «el silencio caduca en el limite ydescarta relojes incompatibles» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void elSilencioCaducaEnElLimiteYDescartaRelojesIncompatibles() {
        assertTrue(KeyringStatus.receiving(true, 7, 7, 1000, 20999, 20));
        assertFalse(KeyringStatus.receiving(true, 7, 7, 1000, 21000, 20));
        assertFalse(KeyringStatus.receiving(true, 7, 7, 2000, 1000, 20));
    }
}
