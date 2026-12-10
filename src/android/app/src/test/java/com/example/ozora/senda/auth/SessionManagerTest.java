/*
 * Nombre: SessionManagerTest.java
 * Descripción: Verifica limpiar, requiereCredencialYTrabajadorReal, caducidadYCierreImpidenReutilizarLaSesion, consultarLaSesionConservaLaIdentidadHastaCerrar con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de SessionManager y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.auth;

import com.example.ozora.senda.model.Worker;
import org.junit.After;
import org.junit.Test;
import static org.junit.Assert.*;

public class SessionManagerTest {

    /** --------------------
     * Diseño lógico: ninguna --> limpiar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Libera el estado y los recursos de prueba para no afectar al siguiente escenario.
     * -------------------- */
    @After public void limpiar() { SessionManager.clear(); }

    /** --------------------
     * Diseño lógico: ninguna --> requiereCredencialYTrabajadorReal() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «requiere credencial ytrabajador real» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void requiereCredencialYTrabajadorReal() {
        for (String token : new String[]{null, "", "  "}) {
            try {
                SessionManager.open(new Worker(1, 1, "Trabajador"), Long.MAX_VALUE, token);
                fail("Debe rechazar una sesión sin credencial");
            } catch (IllegalArgumentException expected) { assertNull(SessionManager.current()); }
        }
        try {
            SessionManager.open(new Worker(-1001, -2001, "Ficticio"), Long.MAX_VALUE, "token");
            fail("Debe rechazar identidades ficticias del acceso anterior");
        } catch (IllegalArgumentException expected) { assertNull(SessionManager.current()); }
    }

    /** --------------------
     * Diseño lógico: ninguna --> caducidadYCierreImpidenReutilizarLaSesion() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «caducidad ycierre impiden reutilizar la sesion» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void caducidadYCierreImpidenReutilizarLaSesion() {
        SessionManager.open(new Worker(1, 1, "Trabajador"), System.currentTimeMillis()-1, "token");
        assertNull(SessionManager.current());
        SessionManager.open(new Worker(1, 1, "Trabajador"), Long.MAX_VALUE, "token");
        assertNotNull(SessionManager.current());
        SessionManager.clear();
        assertNull(SessionManager.current());
    }

    /** --------------------
     * Diseño lógico: ninguna --> consultarLaSesionConservaLaIdentidadHastaCerrar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «consultar la sesion conserva la identidad hasta cerrar» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void consultarLaSesionConservaLaIdentidadHastaCerrar() {
        SessionManager.open(new Worker(1, 1, "Trabajador"), Long.MAX_VALUE, "token");
        assertSame(SessionManager.current(), SessionManager.current());
        SessionManager.clear();
        assertNull(SessionManager.current());
    }
}
