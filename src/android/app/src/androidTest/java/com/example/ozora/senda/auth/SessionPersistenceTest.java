/*
 * Nombre: SessionPersistenceTest.java
 * Descripción: Verifica restauraLaSesionYElCierreLaElimina con fixtures de instrumentación Android.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de SessionPersistence y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.auth;

import android.content.Context;
import android.content.SharedPreferences;
import androidx.test.platform.app.InstrumentationRegistry;
import com.example.ozora.senda.model.Worker;
import org.junit.Test;
import java.util.Map;
import static org.junit.Assert.*;

/** Restauración cifrada con el almacén real de Android, sin usar el servidor. */
public class SessionPersistenceTest {

    /** --------------------
     * Diseño lógico: ninguna --> restauraLaSesionYElCierreLaElimina() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «restaura la sesion yel cierre la elimina» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void restauraLaSesionYElCierreLaElimina() {
        Context context = InstrumentationRegistry.getInstrumentation().getTargetContext();
        SharedPreferences prefs = context.getSharedPreferences("sesion_cifrada", Context.MODE_PRIVATE);
        Map<String, ?> anterior = prefs.getAll();
        String token = "0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef";
        try {
            SessionManager.open(new Worker(2147477000,2147477000,"Prueba"),System.currentTimeMillis()+60000,token);
            assertTrue(prefs.contains("datos"));
            assertFalse(prefs.getString("datos", "").contains(token));
            SessionManager.initialize(context);
            assertNotNull(SessionManager.current());
            assertEquals(token,SessionManager.current().token);
            assertEquals(2147477000,SessionManager.current().worker.id);
            SessionManager.clear();
            SessionManager.initialize(context);
            assertNull(SessionManager.current());
            assertFalse(prefs.contains("datos"));
            SessionManager.open(new Worker(2147477000,2147477000,"Prueba"),1,token);
            SessionManager.initialize(context);
            assertNull(SessionManager.current());
            assertFalse(prefs.contains("datos"));
        } finally {
            SharedPreferences.Editor restore = prefs.edit().clear();
            for (Map.Entry<String, ?> entry : anterior.entrySet()) restore.putString(entry.getKey(),(String)entry.getValue());
            restore.commit();
            SessionManager.initialize(context);
        }
    }
}
