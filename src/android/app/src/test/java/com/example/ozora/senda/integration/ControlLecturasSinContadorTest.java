/*
 * Nombre: ControlLecturasSinContadorTest.java
 * Descripción: Verifica descartaRafagaPeroAceptaLaSiguienteAunqueElValorSeaIgual, contadorLocalValidoParaContrato con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de ControlLecturasSinContador y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.integration;
import org.junit.Test;
import static org.junit.Assert.*;
public class ControlLecturasSinContadorTest {

    /** --------------------
     * Diseño lógico: ninguna --> descartaRafagaPeroAceptaLaSiguienteAunqueElValorSeaIgual() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «descarta rafaga pero acepta la siguiente aunque el valor sea igual» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void descartaRafagaPeroAceptaLaSiguienteAunqueElValorSeaIgual() {
        ControlLecturasSinContador c=new ControlLecturasSinContador();
        assertEquals(0,c.aceptar("S-001",0));
        assertEquals(-1,c.aceptar("S-001",100));
        assertEquals(-1,c.aceptar("S-001",2999));
        assertEquals(1,c.aceptar("S-001",9000));
        c.reiniciar(); assertEquals(0,c.aceptar("S-001",10000));
    }

    /** --------------------
     * Diseño lógico: ninguna --> contadorLocalValidoParaContrato() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «contador local valido para contrato» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void contadorLocalValidoParaContrato() {
        ControlLecturasSinContador c=new ControlLecturasSinContador();
        for(int i=0;i<260;i++) assertEquals(i&255,c.aceptar("S-001",i*9000L));
        assertEquals(-1,c.aceptar(null,3000000));
    }
}
