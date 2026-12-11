/*
 * Nombre: LlaveroFlowTestActivity.java
 * Descripción: Permite probar en un móvil la vinculación QR y la captura conjunta BLE/GPS con diagnóstico visible.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de LlaveroFlowTestActivity con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.integration;

import android.Manifest;
import android.app.Activity;
import android.content.pm.PackageManager;
import android.location.Location;
import android.os.Build;
import android.os.Bundle;
import android.widget.TextView;
import com.example.ozora.senda.R;
import com.example.ozora.senda.model.MedicionAmbiental;
import com.google.mlkit.vision.barcode.common.Barcode;
import com.google.mlkit.vision.codescanner.GmsBarcodeScannerOptions;
import com.google.mlkit.vision.codescanner.GmsBarcodeScanning;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

public final class LlaveroFlowTestActivity extends Activity implements CapturaLlaveroController.Oyente {
    private static final int SOLICITUD = 706;
    private TextView estado, llavero, lectura, gps;
    private CapturaLlaveroController controlador;



    /** --------------------
     * Diseño lógico: Bundle b --> onCreate() --> Ninguna (sin retorno).
     * Entrada: Bundle b.
     * Salida: Ninguna (sin retorno).
     * Descripción: Inicializa la pantalla o componente, recupera su estado y conecta sus controles y dependencias.
     * -------------------- */
    @Override protected void onCreate(Bundle b) {
        super.onCreate(b);
        setContentView(R.layout.activity_llavero_flow_test);
        estado = findViewById(R.id.sendaEstado);
        llavero = findViewById(R.id.sendaLlavero);
        lectura = findViewById(R.id.sendaLectura);
        gps = findViewById(R.id.sendaGps);
        controlador = new CapturaLlaveroController(this, this);
        findViewById(R.id.sendaQr).setOnClickListener(v -> leerQr());
        findViewById(R.id.sendaIniciar).setOnClickListener(v -> solicitarEIniciar());
        findViewById(R.id.sendaDetener).setOnClickListener(v -> detener());
        estado.setText("Preparado. Escanea el QR de un llavero SENDA.");
    }


    /** --------------------
     * Diseño lógico: ninguna --> leerQr() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «leer qr» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private void leerQr() {
        GmsBarcodeScannerOptions op = new GmsBarcodeScannerOptions.Builder()
                .setBarcodeFormats(Barcode.FORMAT_QR_CODE).build();
        GmsBarcodeScanning.getClient(this, op).startScan()
            .addOnSuccessListener(c -> {
                if (!controlador.seleccionarQr(c.getRawValue())) {
                    estado.setText("QR incorrecto: usa S-001, S-002..."); return;
                }
                llavero.setText(controlador.getLlaveroSeleccionado() + "  ·  Seleccionado (sin autorización)");
                lectura.setText("Sin mediciones. Inicia BLE y ubicación.");
                gps.setText("Sin ubicación. Esperando inicio.");
            })
            .addOnCanceledListener(() -> estado.setText("Lectura de QR cancelada."))
            .addOnFailureListener(e -> estado.setText("No se pudo leer el QR: " + e.getMessage()));
    }


    /** --------------------
     * Diseño lógico: ninguna --> solicitarEIniciar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «solicitar einiciar» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private void solicitarEIniciar() {
        if (controlador.getLlaveroSeleccionado() == null) {
            estado.setText("Escanea primero un QR válido."); return;
        }
        List<String> f = new ArrayList<>();
        if (Build.VERSION.SDK_INT >= 31) {
            siFalta(f, Manifest.permission.BLUETOOTH_SCAN);
            siFalta(f, Manifest.permission.BLUETOOTH_CONNECT);
        }
        siFalta(f, Manifest.permission.ACCESS_FINE_LOCATION);
        if (!f.isEmpty()) { requestPermissions(f.toArray(new String[0]), SOLICITUD); return; }
        gps.setText("Buscando una ubicación precisa y reciente...");
        if (!controlador.iniciar()) gps.setText("No se pudo iniciar. Revisa los ajustes del móvil.");
    }


    /** --------------------
     * Diseño lógico: List<String> f, String permiso --> siFalta() --> Ninguna (sin retorno).
     * Entrada: List<String> f, String permiso.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «si falta» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private void siFalta(List<String> f, String permiso) {
        if (checkSelfPermission(permiso) != PackageManager.PERMISSION_GRANTED) f.add(permiso);
    }


    /** --------------------
     * Diseño lógico: int request, String[] p, int[] res --> onRequestPermissionsResult() --> Ninguna (sin retorno).
     * Entrada: int request, String[] p, int[] res.
     * Salida: Ninguna (sin retorno).
     * Descripción: Revisa el resultado de permisos y continúa únicamente con los recursos autorizados.
     * -------------------- */
    @Override public void onRequestPermissionsResult(int request, String[] p, int[] res) {
        super.onRequestPermissionsResult(request, p, res);
        if (request != SOLICITUD) return;
        if (res.length == 0) { estado.setText("Permisos cancelados."); return; }
        for (int r : res) if (r != PackageManager.PERMISSION_GRANTED) {
            estado.setText("Faltan permisos de Bluetooth y ubicación precisa."); return;
        }
        solicitarEIniciar();
    }


    /** --------------------
     * Diseño lógico: String texto --> alCambiarEstado() --> Ninguna (sin retorno).
     * Entrada: String texto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Publica el nuevo estado de captura y el diagnóstico de permisos o recepción.
     * -------------------- */
    @Override public void alCambiarEstado(String texto) { runOnUiThread(() -> estado.setText(texto)); }


    /** --------------------
     * Diseño lógico: Location loc --> alRecibirUbicacion() --> Ninguna (sin retorno).
     * Entrada: Location loc.
     * Salida: Ninguna (sin retorno).
     * Descripción: Entrega o procesa una posición GPS recibida sin crear coordenadas ficticias.
     * -------------------- */
    @Override public void alRecibirUbicacion(Location loc) {
        gps.setText(String.format(Locale.ROOT,
           "%s  ·  %.6f, %.6f\nPrecisión estimada: ±%.1f m",
           loc.getProvider() == null ? "Ubicación" : loc.getProvider().toUpperCase(Locale.ROOT),
           loc.getLatitude(), loc.getLongitude(), loc.getAccuracy()));
    }


    /** --------------------
     * Diseño lógico: MedicionAmbiental m, int rssi --> alPrepararMedicion() --> Ninguna (sin retorno).
     * Entrada: MedicionAmbiental m, int rssi.
     * Salida: Ninguna (sin retorno).
     * Descripción: Recibe una lectura de ozono validada para guardarla en la ruta y actualizar su estado.
     * -------------------- */
    @Override public void alPrepararMedicion(MedicionAmbiental m, int rssi) {
        lectura.setText(String.format(Locale.ROOT,
                "%d ppb  ·  %.3f ppm\nLlavero: %s  ·  Contador: %d  ·  RSSI: %d dBm\nUbicación: %.6f, %.6f  ·  ±%.1f m\nUTC: %s\nNO ENVIADA",
                m.valorPpb, m.convertirAPpm(), m.idLlavero, m.contador, rssi,
                m.latitud, m.longitud, m.precisionMetros, m.fechaIso8601));
    }


    /** --------------------
     * Diseño lógico: String motivo --> alDescartarMedicion() --> Ninguna (sin retorno).
     * Entrada: String motivo.
     * Salida: Ninguna (sin retorno).
     * Descripción: Informa del motivo por el que una lectura no supera la validación de captura.
     * -------------------- */
    @Override public void alDescartarMedicion(String motivo) { lectura.setText("Esperando medición válida: " + motivo); }


    /** --------------------
     * Diseño lógico: ninguna --> detener() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «detener» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private void detener() { controlador.detener(); estado.setText("Captura detenida."); }


    /** --------------------
     * Diseño lógico: ninguna --> onStop() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Detiene las escuchas o refrescos asociados a la pantalla al dejar de estar visible.
     * -------------------- */
    @Override protected void onStop() { controlador.detener(); super.onStop(); }
}
