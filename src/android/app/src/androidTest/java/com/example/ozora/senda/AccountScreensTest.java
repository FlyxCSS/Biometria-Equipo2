/*
 * Nombre: AccountScreensTest.java
 * Descripción: Verifica prefs, open, section, llaveroSinVincularDesvinculacionYAjustesDelPerfil, unRecorridoActivoImpideDesvincularYLaRecepcionCaduca con fixtures de instrumentación Android.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de AccountScreens y comprobación de sus errores y límites.
 */
package com.example.ozora.senda;

import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Bitmap;
import androidx.test.core.app.ActivityScenario;
import androidx.test.platform.app.InstrumentationRegistry;
import com.example.ozora.senda.auth.SessionManager;
import com.example.ozora.senda.model.Worker;
import com.example.ozora.senda.ui.AccountActivity;
import com.example.ozora.senda.routes.RouteManager;
import com.example.ozora.senda.routes.RutaService;
import org.junit.Test;
import java.io.File;
import java.io.FileOutputStream;
import static androidx.test.espresso.Espresso.onView;
import static androidx.test.espresso.Espresso.pressBack;
import static androidx.test.espresso.action.ViewActions.*;
import static androidx.test.espresso.assertion.ViewAssertions.matches;
import static androidx.test.espresso.matcher.ViewMatchers.*;
import static org.junit.Assert.*;
import static org.hamcrest.Matchers.not;

public class AccountScreensTest {
    private final Context context = InstrumentationRegistry.getInstrumentation().getTargetContext();
    private final Worker worker = new Worker(2147478000, 2147478000, "Trabajadora de prueba");

    /** --------------------
     * Diseño lógico: ninguna --> prefs() --> SharedPreferences.
     * Entrada: ninguna.
     * Salida: SharedPreferences.
     * Descripción: Comprueba el escenario «prefs» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private SharedPreferences prefs() { return context.getSharedPreferences("campo-" + worker.id + "-" + worker.parkId, Context.MODE_PRIVATE); }

    /** --------------------
     * Diseño lógico: ninguna --> open() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Prepara el entorno y las dependencias aisladas requeridas por las comprobaciones de esta suite.
     * -------------------- */
    private void open() { SessionManager.open(worker, Long.MAX_VALUE, "solo-prueba-local"); }

    /** --------------------
     * Diseño lógico: int tab --> section() --> Intent.
     * Entrada: int tab.
     * Salida: Intent.
     * Descripción: Comprueba el escenario «section» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private Intent section(int tab) { return new Intent(context, MainActivity.class).putExtra(MainActivity.EXTRA_SECTION, tab); }

    /** --------------------
     * Diseño lógico: ninguna --> llaveroSinVincularDesvinculacionYAjustesDelPerfil() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «llavero sin vincular desvinculacion yajustes del perfil» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void llaveroSinVincularDesvinculacionYAjustesDelPerfil() throws Exception {
        prefs().edit().clear().commit();
        open();
        try {
            try (ActivityScenario<MainActivity> screen = ActivityScenario.launch(section(R.id.tab_sensor))) {
                onView(withId(R.id.keyring_status)).check(matches(withText(R.string.keyring_none)));
                onView(withId(R.id.button_select_sensor)).check(matches(withText(R.string.keyring_scan)));
                capture("keyring-empty.png");
                screen.onActivity(a -> prefs().edit().putString("sensor", "S-001").putLong("sensor_linked_at", System.currentTimeMillis()).commit());
                screen.recreate();
                onView(withId(R.id.keyring_id)).check(matches(withText("S-001")));
                onView(withId(R.id.keyring_status)).check(matches(withText(R.string.keyring_silent)));
                onView(withId(R.id.text_last_o3)).check(matches(withText(R.string.keyring_last)));
                capture("keyring-selected.png");
                onView(withId(R.id.button_select_sensor)).perform(scrollTo(), click());
                onView(withText("Cancelar")).perform(click());
                assertEquals("S-001", prefs().getString("sensor", null));
                // La desvinculación requiere confirmación del servidor; cancelar conserva la selección.
                assertTrue(prefs().contains("sensor_linked_at"));
            }
            open();
            prefs().edit().putString("account_email", "trabajadora@example.invalid").commit();
            try (ActivityScenario<MainActivity> screen = ActivityScenario.launch(section(R.id.tab_mas))) {
                onView(withId(R.id.text_account)).check(matches(withText(worker.name)));
                capture("account-settings.png");
                onView(withId(R.id.button_profile)).perform(scrollTo(), click());
                onView(withId(R.id.profile_name)).check(matches(withText(worker.name)));
                onView(withId(R.id.profile_email)).check(matches(withText("trabajadora@example.invalid")));
                capture("account-profile.png");
                onView(withId(R.id.profile_name)).perform(scrollTo(), replaceText("Judith de prueba"), closeSoftKeyboard());
                onView(withId(R.id.account_root)).perform(swipeUp());
                onView(withId(R.id.profile_phone)).perform(scrollTo(), replaceText("+34 600 123 456"), closeSoftKeyboard());
                onView(withId(R.id.profile_save)).perform(scrollTo(), click());
                assertEquals("Judith de prueba", prefs().getString("profile_name", null));
                assertEquals("+34 600 123 456", prefs().getString("profile_phone", null));
                onView(withId(R.id.text_account)).check(matches(withText("Judith de prueba")));
            }
        } finally { prefs().edit().clear().commit(); SessionManager.clear(); }
    }

    /** --------------------
     * Diseño lógico: ninguna --> unRecorridoActivoImpideDesvincularYLaRecepcionCaduca() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «un recorrido activo impide desvincular yla recepcion caduca» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void unRecorridoActivoImpideDesvincularYLaRecepcionCaduca() throws Exception {
        open();
        prefs().edit().putString("sensor", "S-001").commit();
        try (RouteManager db = new RouteManager(context)) {
            long route = db.iniciar(worker.id, worker.parkId, "S-001");
            RutaService.actual = route;
            RutaService.ultimoAnuncio = android.os.SystemClock.elapsedRealtime();
            try (ActivityScenario<MainActivity> screen = ActivityScenario.launch(section(R.id.tab_sensor))) {
                onView(withId(R.id.button_select_sensor)).check(matches(not(isEnabled())));
                onView(withId(R.id.keyring_status)).check(matches(withText(R.string.keyring_receiving)));
                capture("keyring-receiving.png");
                screen.onActivity(a -> RutaService.ultimoAnuncio = android.os.SystemClock.elapsedRealtime() - 30000);
                screen.recreate();
                onView(withId(R.id.keyring_status)).check(matches(withText(R.string.keyring_silent)));
            } finally {
                RutaService.actual = 0; RutaService.ultimoAnuncio = 0;
                db.getWritableDatabase().delete("ruta", "id=?", new String[]{String.valueOf(route)});
                prefs().edit().clear().commit(); SessionManager.clear();
            }
        }
    }

    /** --------------------
     * Diseño lógico: String name --> capture() --> Ninguna (sin retorno).
     * Entrada: String name.
     * Salida: Ninguna (sin retorno).
     * Descripción: Guarda una captura de la pantalla de prueba con el nombre recibido para inspección visual.
     * -------------------- */
    private void capture(String name) throws Exception {
        android.app.Instrumentation i = InstrumentationRegistry.getInstrumentation();
        i.waitForIdleSync();
        Bitmap image = i.getUiAutomation().takeScreenshot();
        try (FileOutputStream output = new FileOutputStream(new File(context.getFilesDir(), name))) {
            image.compress(Bitmap.CompressFormat.PNG, 100, output);
        }
        image.recycle();
    }
}
