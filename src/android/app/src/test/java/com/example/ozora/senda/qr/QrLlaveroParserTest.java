/*
 * Nombre: QrLlaveroParserTest.java
 * Descripción: Verifica permiteCodigosSenda, rechazaOtrosCodigos con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de QrLlaveroParser y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.qr;
import org.junit.Test;
import static org.junit.Assert.*;
public class QrLlaveroParserTest {


    /** --------------------
     * Diseño lógico: ninguna --> permiteCodigosSenda() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «permite codigos senda» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void permiteCodigosSenda() {
        assertEquals("S-001", QrLlaveroParser.extraerIdentificador(" s-001 "));
        assertEquals("S-123456", QrLlaveroParser.extraerIdentificador("S-123456"));
    }


    /** --------------------
     * Diseño lógico: ninguna --> rechazaOtrosCodigos() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «rechaza otros codigos» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void rechazaOtrosCodigos() {
        assertNull(QrLlaveroParser.extraerIdentificador("S-ABC"));
        assertNull(QrLlaveroParser.extraerIdentificador("https://example.com"));
        assertNull(QrLlaveroParser.extraerIdentificador(""));
        assertNull(QrLlaveroParser.extraerIdentificador(null));
    }
}
