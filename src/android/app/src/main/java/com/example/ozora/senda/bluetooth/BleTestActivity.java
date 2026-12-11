/*
 * Nombre: BleTestActivity.java
 * Descripción: Ofrece una pantalla de diagnóstico para inspeccionar anuncios BLE y permisos en un teléfono.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de BleTestActivity con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.bluetooth;

import android.Manifest;
import android.app.Activity;
import android.bluetooth.BluetoothAdapter;
import android.bluetooth.BluetoothManager;
import android.content.Context;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Bundle;
import android.widget.Button;
import android.widget.TextView;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

/** Activity temporal: no cambia MainActivity ni los contratos de los demás módulos. */
public final class BleTestActivity extends Activity implements BleScanner.Oyente {
    private static final int SOLICITUD_PERMISOS = 101;
    private BleScanner escaner;
    private TextView textoEstado;
    private TextView textoMedida;
    private Button botonIniciar;
    private Button botonDetener;



    /** --------------------
     * Diseño lógico: Bundle savedInstanceState --> onCreate() --> Ninguna (sin retorno).
     * Entrada: Bundle savedInstanceState.
     * Salida: Ninguna (sin retorno).
     * Descripción: Inicializa la vista de prueba y configura sus botones.
     * -------------------- */
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(com.example.ozora.senda.R.layout.activity_ble_test);
        textoEstado = findViewById(com.example.ozora.senda.R.id.textoEstadoBle);
        textoMedida = findViewById(com.example.ozora.senda.R.id.textoMedidaBle);
        botonIniciar = findViewById(com.example.ozora.senda.R.id.botonIniciarBle);
        botonDetener = findViewById(com.example.ozora.senda.R.id.botonDetenerBle);
        escaner = new BleScanner(this, this);
        botonIniciar.setOnClickListener(v -> comprobarEIniciar());
        botonDetener.setOnClickListener(v -> detener());
        mostrarEstado("Listo. Activa Bluetooth y pulsa Iniciar escaneo.");
    }



    /** --------------------
     * Diseño lógico: ninguna --> comprobarEIniciar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Verifica Bluetooth y solicita permisos de forma previa al escaneo.
     * -------------------- */
    private void comprobarEIniciar() {
        BluetoothManager gestor = (BluetoothManager) getSystemService(Context.BLUETOOTH_SERVICE);
        BluetoothAdapter adaptador = gestor == null ? null : gestor.getAdapter();
        if (adaptador == null) {
            mostrarEstado("Este teléfono no dispone de Bluetooth.");
            return;
        }
        List<String> pendientes = new ArrayList<>();
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            anadirSiFalta(pendientes, Manifest.permission.BLUETOOTH_SCAN);
            anadirSiFalta(pendientes, Manifest.permission.BLUETOOTH_CONNECT);
        }
        anadirSiFalta(pendientes, Manifest.permission.ACCESS_COARSE_LOCATION);
        anadirSiFalta(pendientes, Manifest.permission.ACCESS_FINE_LOCATION);
        if (!pendientes.isEmpty()) {
            requestPermissions(pendientes.toArray(new String[0]), SOLICITUD_PERMISOS);
            return;
        }
        try {
            if (!adaptador.isEnabled()) {
                mostrarEstado("Activa Bluetooth desde los ajustes y vuelve a pulsar Iniciar.");
                return;
            }
        } catch (SecurityException error) {
            mostrarEstado("Falta permiso para consultar Bluetooth.");
            return;
        }
        if (escaner.iniciarEscaneo()) {
            mostrarEstado("Buscando tramas SENDA... Acerca el llavero S-001.");
        }
    }



    /** --------------------
     * Diseño lógico: List<String> pendientes, String permiso --> anadirSiFalta() --> Ninguna (sin retorno).
     * Entrada: List<String> pendientes, String permiso.
     * Salida: Ninguna (sin retorno).
     * Descripción: Añade un permiso a la solicitud si Android no lo ha concedido.
     * -------------------- */
    private void anadirSiFalta(List<String> pendientes, String permiso) {
        if (checkSelfPermission(permiso) != PackageManager.PERMISSION_GRANTED) {
            pendientes.add(permiso);
        }
    }



    /** --------------------
     * Diseño lógico: int codigo, String[] permisos, int[] resultados --> onRequestPermissionsResult() --> Ninguna (sin retorno).
     * Entrada: int codigo, String[] permisos, int[] resultados.
     * Salida: Ninguna (sin retorno).
     * Descripción: Continua el escaneo solo si se concedieron los permisos.
     * -------------------- */
    @Override
    public void onRequestPermissionsResult(int codigo, String[] permisos, int[] resultados) {
        super.onRequestPermissionsResult(codigo, permisos, resultados);
        if (codigo != SOLICITUD_PERMISOS) return;
        if (resultados.length == 0) {
            mostrarEstado("Solicitud de permisos cancelada.");
            return;
        }
        for (int resultado : resultados) {
            if (resultado != PackageManager.PERMISSION_GRANTED) {
                mostrarEstado("Permiso denegado. Habilítalo en Ajustes de SENDA.");
                return;
            }
        }
        comprobarEIniciar();
    }



    /** --------------------
     * Diseño lógico: IBeaconParser.Resultado medida, String direccionMac --> alRecibirTrama() --> Ninguna (sin retorno).
     * Entrada: IBeaconParser.Resultado medida, String direccionMac.
     * Salida: Ninguna (sin retorno).
     * Descripción: Muestra el contenido de una trama iBeacon válida en pantalla.
     * -------------------- */
    @Override
    public void alRecibirTrama(IBeaconParser.Resultado medida, String direccionMac) {
        runOnUiThread(() -> {
            String valor;
            if (medida.esOzono()) valor = medida.obtenerOzonoPpb() == null ? "O3: no disponible"
                    : String.format(Locale.ROOT, "O3: %d ppb (%.3f ppm)", medida.minor, medida.minor / 1000.0);
            else if (medida.esTemperatura()) valor = medida.obtenerTemperaturaC() == null ? "Temperatura: no disponible"
                    : String.format(Locale.ROOT, "Temperatura: %.2f °C", medida.obtenerTemperaturaC());
            else valor = medida.obtenerBateriaPorcentaje() == null ? "Bateria: no disponible"
                    : "Bateria: " + medida.obtenerBateriaPorcentaje() + " % aprox.";
            textoMedida.setText("Llavero: " + (medida.nombreBle == null ? "nombre no anunciado" : medida.nombreBle)
                    + "\nMAC: " + direccionMac
                    + "\nUUID: " + medida.uuid
                    + "\nMajor: " + medida.major + " / Contador: " + (medida.contador < 0 ? "sin contador BLE" : medida.contador)
                    + "\nMinor: " + medida.minor
                    + "\n" + valor
                    + "\nRSSI: " + medida.rssi + " dBm");
            mostrarEstado("Trama SENDA recibida correctamente.");
        });
    }



    /** --------------------
     * Diseño lógico: String mensaje --> alOcurrirError() --> Ninguna (sin retorno).
     * Entrada: String mensaje.
     * Salida: Ninguna (sin retorno).
     * Descripción: Muestra los errores informados por el escáner.
     * -------------------- */
    @Override
    public void alOcurrirError(String mensaje) {
        runOnUiThread(() -> mostrarEstado(mensaje));
    }



    /** --------------------
     * Diseño lógico: String mensaje --> mostrarEstado() --> Ninguna (sin retorno).
     * Entrada: String mensaje.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza el texto de estado de la prueba BLE.
     * -------------------- */
    private void mostrarEstado(String mensaje) {
        textoEstado.setText(mensaje);
    }



    /** --------------------
     * Diseño lógico: ninguna --> detener() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Detiene el escaneo si está activo.
     * -------------------- */
    private void detener() {
        if (escaner != null) escaner.detenerEscaneo();
        mostrarEstado("Escaneo detenido.");
    }



    /** --------------------
     * Diseño lógico: ninguna --> onStop() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Detiene el escaneo cuando la pantalla deja de ser visible.
     * -------------------- */
    @Override
    protected void onStop() {
        detener();
        super.onStop();
    }
}
