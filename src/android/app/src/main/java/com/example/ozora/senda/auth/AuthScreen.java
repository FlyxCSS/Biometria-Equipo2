/*
 * Nombre: AuthScreen.java
 * Descripción: Construye los controles comunes de acceso y recuperación, incluidos errores y espera accesibles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de AuthScreen con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.auth;

import android.view.View;
import android.widget.EditText;
import android.widget.TextView;
import com.example.ozora.senda.R;
import com.example.ozora.senda.ui.FieldScreen;

/** Presentación compartida del acceso y la solicitud de recuperación. */
public abstract class AuthScreen extends FieldScreen {
    protected EditText email;
    protected EditText password;
    private TextView feedback;


    /** --------------------
     * Diseño lógico: ninguna --> mostrarFormulario() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Infla el formulario de acceso, configura los campos y protege el contenido de las barras del sistema.
     * -------------------- */
    protected void mostrarFormulario() {
        setContentView(R.layout.activity_auth);
        protegerBarras(findViewById(R.id.auth_scroll));
        androidx.core.view.WindowInsetsControllerCompat bars =
                new androidx.core.view.WindowInsetsControllerCompat(getWindow(), getWindow().getDecorView());
        bars.setAppearanceLightStatusBars(true);
        bars.setAppearanceLightNavigationBars(false);
        View hero = findViewById(R.id.auth_hero);
        android.view.ViewGroup.LayoutParams heroSize = hero.getLayoutParams();
        heroSize.height = dp(Math.max(160, Math.min(230, getResources().getConfiguration().screenHeightDp - 570)));
        hero.setLayoutParams(heroSize);
        email = findViewById(R.id.auth_email);
        password = findViewById(R.id.auth_password);
        ojoContrasena(password);
        feedback = findViewById(R.id.auth_feedback);
    }


    /** --------------------
     * Diseño lógico: String titulo --> pagina() --> Ninguna (sin retorno).
     * Entrada: String titulo.
     * Salida: Ninguna (sin retorno).
     * Descripción: Retira la referencia al aviso del formulario y construye la página base con el título solicitado.
     * -------------------- */
    @Override protected void pagina(String titulo) {
        feedback = null;
        super.pagina(titulo);
    }


    /** --------------------
     * Diseño lógico: String texto --> mensaje() --> Ninguna (sin retorno).
     * Entrada: String texto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza el texto accesible del aviso del formulario y oculta la región cuando el mensaje está vacío.
     * -------------------- */
    @Override protected void mensaje(String texto) {
        if (feedback == null) {
            super.mensaje(texto);
            return;
        }
        if (isFinishing() || isDestroyed()) return;
        feedback.setText(texto);
        feedback.setVisibility(texto == null || texto.isEmpty() ? View.GONE : View.VISIBLE);
    }


    /** --------------------
     * Diseño lógico: boolean esperando --> mostrarEspera() --> Ninguna (sin retorno).
     * Entrada: boolean esperando.
     * Salida: Ninguna (sin retorno).
     * Descripción: Muestra el progreso y bloquea los controles que podrían duplicar la petición.
     * -------------------- */
    protected void mostrarEspera(boolean esperando) {
        View progress = findViewById(R.id.auth_progress);
        if (progress == null) return;
        progress.setVisibility(esperando ? View.VISIBLE : View.GONE);
        for (int id : new int[]{R.id.auth_submit, R.id.auth_biometric, R.id.auth_forgot}) {
            findViewById(id).setEnabled(!esperando);
        }
        email.setEnabled(!esperando);
        password.setEnabled(!esperando);
    }
}
