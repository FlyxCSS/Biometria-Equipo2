/*
 * Nombre: QrScannerActivity.java
 * Descripción: Lee el QR con la cámara o entrada manual y devuelve al llamador el identificador validado.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de QrScannerActivity con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.qr;

import android.os.Bundle;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.TextView;
import com.example.ozora.senda.R;
import com.example.ozora.senda.auth.SessionManager;
import com.example.ozora.senda.ui.FieldScreen;
import com.google.mlkit.vision.barcode.common.Barcode;
import com.google.mlkit.vision.codescanner.GmsBarcodeScannerOptions;
import com.google.mlkit.vision.codescanner.GmsBarcodeScanning;

/** Selección local; el servidor sigue comprobando la asignación del llavero. */
public final class QrScannerActivity extends FieldScreen {
    private Button scan;
    private SessionManager session;
    private boolean manualVisible;

    /** --------------------
     * Diseño lógico: ninguna --> onStart() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Reanuda las escuchas o refrescos que deben ejecutarse mientras la pantalla está visible.
     * -------------------- */
    @Override protected void onStart() {
        super.onStart();
        if (session == null || SessionManager.current() != session) finish();
    }

    /** --------------------
     * Diseño lógico: Bundle state --> onCreate() --> Ninguna (sin retorno).
     * Entrada: Bundle state.
     * Salida: Ninguna (sin retorno).
     * Descripción: Inicializa la pantalla o componente, recupera su estado y conecta sus controles y dependencias.
     * -------------------- */
    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        session = SessionManager.current();
        if (session == null) { finish(); return; }
        setContentView(R.layout.activity_link_keyring);
        protegerBarras(findViewById(R.id.qr_scroll));
        scan = findViewById(R.id.qr_scan);
        scan.setOnClickListener(v -> scan());
        findViewById(R.id.qr_frame).setOnClickListener(v -> scan());
        androidx.core.view.WindowInsetsControllerCompat bars =
                new androidx.core.view.WindowInsetsControllerCompat(getWindow(), getWindow().getDecorView());
        bars.setAppearanceLightStatusBars(false);
        findViewById(R.id.qr_back).setOnClickListener(v -> finish());
        findViewById(R.id.qr_manual).setOnClickListener(v -> manual());
        findViewById(R.id.qr_gps).setOnClickListener(v -> result(null));
        EditText code = findViewById(R.id.qr_code);
        if (state == null) code.setText(getIntent().getStringExtra("sensor"));
        code.addTextChangedListener(new android.text.TextWatcher() {

            /** --------------------
             * Diseño lógico: CharSequence s, int start, int count, int after --> beforeTextChanged() --> Ninguna (sin retorno).
             * Entrada: CharSequence s, int start, int count, int after.
             * Salida: Ninguna (sin retorno).
             * Descripción: Recibe el estado del texto anterior a la edición; este callback no modifica el contenido.
             * -------------------- */
            @Override public void beforeTextChanged(CharSequence s, int start, int count, int after) {}

            /** --------------------
             * Diseño lógico: CharSequence s, int start, int before, int count --> onTextChanged() --> Ninguna (sin retorno).
             * Entrada: CharSequence s, int start, int before, int count.
             * Salida: Ninguna (sin retorno).
             * Descripción: Actualiza la validación de la entrada manual cuando cambia su contenido.
             * -------------------- */
            @Override public void onTextChanged(CharSequence s, int start, int before, int count) { code.setError(null); }

            /** --------------------
             * Diseño lógico: android.text.Editable value --> afterTextChanged() --> Ninguna (sin retorno).
             * Entrada: android.text.Editable value.
             * Salida: Ninguna (sin retorno).
             * Descripción: Recibe la entrada ya editada; delega la validación al flujo del formulario.
             * -------------------- */
            @Override public void afterTextChanged(android.text.Editable value) {}
        });
        manualVisible = state != null && state.getBoolean("manual");
        showManual();
        findViewById(R.id.qr_confirm).setOnClickListener(v -> selectManual());
        code.setOnEditorActionListener((v, action, event) -> {
            if (action != android.view.inputmethod.EditorInfo.IME_ACTION_DONE) return false;
            selectManual(); return true;
        });
    }

    /** --------------------
     * Diseño lógico: Bundle state --> onSaveInstanceState() --> Ninguna (sin retorno).
     * Entrada: Bundle state.
     * Salida: Ninguna (sin retorno).
     * Descripción: Guarda los campos de estado de esta pantalla para recuperarlos tras una recreación.
     * -------------------- */
    @Override protected void onSaveInstanceState(Bundle state) {
        super.onSaveInstanceState(state);
        state.putBoolean("manual", manualVisible);
    }

    /** --------------------
     * Diseño lógico: ninguna --> manual() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Alterna entre cámara y formulario de entrada manual del código de llavero.
     * -------------------- */
    private void manual() { manualVisible = !manualVisible; showManual(); }

    /** --------------------
     * Diseño lógico: ninguna --> showManual() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza los paneles de cámara y código manual y el texto de su selector.
     * -------------------- */
    private void showManual() {
        findViewById(R.id.qr_manual_group).setVisibility(manualVisible ? View.VISIBLE : View.GONE);
        findViewById(R.id.qr_camera_panel).setVisibility(manualVisible ? View.GONE : View.VISIBLE);
        ((TextView)findViewById(R.id.qr_manual)).setText(manualVisible ? R.string.qr_camera : R.string.qr_manual);
    }

    /** --------------------
     * Diseño lógico: ninguna --> selectManual() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Normaliza y valida el código introducido antes de devolverlo al llamador.
     * -------------------- */
    private void selectManual() {
        EditText code = findViewById(R.id.qr_code);
        String sensor = QrLlaveroParser.extraerIdentificador(code.getText().toString());
        if (sensor == null) { code.setError(getString(R.string.qr_invalid)); code.requestFocus(); }
        else result(sensor);
    }

    /** --------------------
     * Diseño lógico: ninguna --> scan() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Abre el lector de Google restringido a QR y bloquea el botón mientras se obtiene el resultado.
     * -------------------- */
    private void scan() {
        if (!scan.isEnabled()) return;
        scan.setEnabled(false); message(getString(R.string.qr_opening));
        GmsBarcodeScannerOptions options = new GmsBarcodeScannerOptions.Builder()
                .setBarcodeFormats(Barcode.FORMAT_QR_CODE).build();
        try {
            GmsBarcodeScanning.getClient(this, options).startScan()
                    .addOnSuccessListener(barcode -> {
                        if (isFinishing() || isDestroyed()) return;
                        String sensor = QrLlaveroParser.extraerIdentificador(barcode.getRawValue());
                        if (sensor == null) message(getString(R.string.qr_invalid)); else result(sensor);
                    })
                    .addOnCanceledListener(() -> message(getString(R.string.qr_cancelled)))
                    .addOnFailureListener(error -> message(getString(R.string.qr_failure)))
                    .addOnCompleteListener(task -> {
                        if (!isFinishing() && !isDestroyed()) scan.setEnabled(true);
                    });
        } catch (RuntimeException error) {
            scan.setEnabled(true); message(getString(R.string.qr_failure));
        }
    }

    /** --------------------
     * Diseño lógico: String text --> message() --> Ninguna (sin retorno).
     * Entrada: String text.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza el aviso de lectura QR si la pantalla no se ha destruido.
     * -------------------- */
    private void message(String text) {
        if (isFinishing() || isDestroyed()) return;
        TextView view = findViewById(R.id.qr_feedback);
        view.setText(text); view.setVisibility(text.isEmpty() ? View.GONE : View.VISIBLE);
    }

    /** --------------------
     * Diseño lógico: String sensor --> result() --> Ninguna (sin retorno).
     * Entrada: String sensor.
     * Salida: Ninguna (sin retorno).
     * Descripción: Devuelve el identificador del llavero solo si la sesión sigue siendo la misma.
     * -------------------- */
    private void result(String sensor) {
        if (SessionManager.current() != session) { finish(); return; }
        setResult(RESULT_OK, new android.content.Intent().putExtra("sensor", sensor));
        finish();
    }
}
