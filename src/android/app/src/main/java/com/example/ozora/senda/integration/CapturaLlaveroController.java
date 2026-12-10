/*
 * Nombre: CapturaLlaveroController.java
 * Descripción: Relaciona anuncios del llavero con ubicación y preparadores.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Relaciona anuncios del llavero con ubicación y preparadores.
 */
package com.example.ozora.senda.integration;

import android.content.Context;
import android.location.Location;
import android.os.Handler;
import android.os.Looper;
import android.os.SystemClock;
import com.example.ozora.senda.bluetooth.BleScanner;
import com.example.ozora.senda.bluetooth.IBeaconParser;
import com.example.ozora.senda.bluetooth.EstadoLlavero;
import com.example.ozora.senda.location.LocationTracker;
import com.example.ozora.senda.model.MedicionAmbiental;
import com.example.ozora.senda.model.MedicionTemperatura;
import com.example.ozora.senda.qr.QrLlaveroParser;

/** La selección QR NO es autorización. No transmite al servidor. */
public final class CapturaLlaveroController implements BleScanner.Oyente, LocationTracker.Oyente {
    public interface Oyente {

        /** --------------------
         * Diseño lógico: ninguna --> alRecibirAnuncio() --> Ninguna (sin retorno).
         * Entrada: ninguna.
         * Salida: Ninguna (sin retorno).
         * Descripción: Filtra el anuncio por identidad del llavero y lo dirige al preparador del tipo de medida.
         * -------------------- */
        default void alRecibirAnuncio() {}

        /** --------------------
         * Diseño lógico: MedicionTemperatura medicion --> alPrepararTemperatura() --> Ninguna (sin retorno).
         * Entrada: MedicionTemperatura medicion.
         * Salida: Ninguna (sin retorno).
         * Descripción: Recibe una temperatura validada para guardarla de forma independiente al ozono.
         * -------------------- */
        default void alPrepararTemperatura(MedicionTemperatura medicion) {}


        /** --------------------
         * Diseño lógico: String mensaje --> alCambiarEstado() --> Ninguna (sin retorno).
         * Entrada: String mensaje.
         * Salida: Ninguna (sin retorno).
         * Descripción: Publica el nuevo estado de captura y el diagnóstico de permisos o recepción.
         * -------------------- */
        void alCambiarEstado(String mensaje);


        /** --------------------
         * Diseño lógico: Location ubicacion --> alRecibirUbicacion() --> Ninguna (sin retorno).
         * Entrada: Location ubicacion.
         * Salida: Ninguna (sin retorno).
         * Descripción: Entrega o procesa una posición GPS recibida sin crear coordenadas ficticias.
         * -------------------- */
        void alRecibirUbicacion(Location ubicacion);


        /** --------------------
         * Diseño lógico: MedicionAmbiental medicion, int rssi --> alPrepararMedicion() --> Ninguna (sin retorno).
         * Entrada: MedicionAmbiental medicion, int rssi.
         * Salida: Ninguna (sin retorno).
         * Descripción: Recibe una lectura de ozono validada para guardarla en la ruta y actualizar su estado.
         * -------------------- */
        void alPrepararMedicion(MedicionAmbiental medicion, int rssi);


        /** --------------------
         * Diseño lógico: String motivo --> alDescartarMedicion() --> Ninguna (sin retorno).
         * Entrada: String motivo.
         * Salida: Ninguna (sin retorno).
         * Descripción: Informa del motivo por el que una lectura no supera la validación de captura.
         * -------------------- */
        void alDescartarMedicion(String motivo);
    }
    private final BleScanner ble;
    private final LocationTracker gps;
    private final Oyente oyente;
    private final Handler principal = new Handler(Looper.getMainLooper());
    private final PreparadorMediciones preparador = new PreparadorMediciones();
    private String llavero;
    private final PreparadorTemperaturas preparadorTemperaturas = new PreparadorTemperaturas();
    private IBeaconParser.Resultado temperaturaPendiente;
    private long instanteTemperaturaPendiente;
    private Location ultima;
    private boolean activo;
    private IBeaconParser.Resultado pendienteUbicacion;
    private long instantePendienteMs;
    private static final long MAX_ESPERA_TRAMA_MS = 10_000L;



    /** --------------------
     * Diseño lógico: Context contexto, Oyente oyente --> CapturaLlaveroController() --> CapturaLlaveroController.
     * Entrada: Context contexto, Oyente oyente.
     * Salida: CapturaLlaveroController.
     * Descripción: Inicializa oyente, ble, gps con las dependencias y valores recibidos.
     * -------------------- */
    public CapturaLlaveroController(Context contexto, Oyente oyente) {
        if (oyente == null) throw new IllegalArgumentException("Oyente obligatorio");
        this.oyente = oyente;
        this.ble = new BleScanner(contexto, this);
        this.gps = new LocationTracker(contexto, this);
    }


    /** --------------------
     * Diseño lógico: String texto --> seleccionarQr() --> boolean.
     * Entrada: String texto.
     * Salida: boolean.
     * Descripción: Selecciona localmente; no consulta inventario ni asigna trabajador.
     * -------------------- */
    public boolean seleccionarQr(String texto) {
        String normalizado = QrLlaveroParser.extraerIdentificador(texto);
        if (normalizado == null) return false;
        detener(); llavero = normalizado; ultima = null; preparador.reiniciar();
        informar("QR aceptado localmente: " + llavero + ". Pendiente de autorización REST.");
        return true;
    }


    /** --------------------
     * Diseño lógico: ninguna --> getLlaveroSeleccionado() --> String.
     * Entrada: ninguna.
     * Salida: String.
     * Descripción: Devuelve llavero calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public String getLlaveroSeleccionado() { return llavero; }


    /** --------------------
     * Diseño lógico: ninguna --> iniciar() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Requiere permisos concedidos previamente por Activity.
     * -------------------- */
    public boolean iniciar() {
        if (llavero == null) { informar("Escanea primero un QR válido."); return false; }
        detener(); ultima = null; preparador.reiniciar(); activo = true;
        boolean okGps = gps.iniciar();
        boolean okBle = ble.iniciarEscaneo();
        if (!okGps || !okBle) {
            detener();
            informar("No se pudo iniciar BLE y ubicación. Revisa permisos, Bluetooth y ubicación.");
            return false;
        }
        informar("Capturando " + llavero + ". Buscando ubicación reciente...");
        return true;
    }


    /** --------------------
     * Diseño lógico: ninguna --> detener() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cancela escaneo y callbacks, descarta temperatura pendiente y reinicia la telemetría compartida.
     * -------------------- */
    public void detener() { preparadorTemperaturas.reiniciar(); temperaturaPendiente = null; instanteTemperaturaPendiente = 0; activo = false; EstadoLlavero.COMPARTIDO.reiniciar(); principal.removeCallbacksAndMessages(null); ble.detenerEscaneo(); gps.detener(); ultima = null; pendienteUbicacion = null; instantePendienteMs = 0; }


    /** --------------------
     * Diseño lógico: IBeaconParser.Resultado trama, String mac --> alRecibirTrama() --> Ninguna (sin retorno).
     * Entrada: IBeaconParser.Resultado trama, String mac.
     * Salida: Ninguna (sin retorno).
     * Descripción: Entrega al consumidor el resultado de decodificar el anuncio BLE recibido.
     * -------------------- */
    @Override public void alRecibirTrama(IBeaconParser.Resultado trama, String mac) {
        principal.post(() -> {
            if (!activo || llavero == null || trama == null || trama.nombreBle == null
                    || !llavero.equalsIgnoreCase(trama.nombreBle)) return;
            oyente.alRecibirAnuncio();
            EstadoLlavero.COMPARTIDO.actualizar(trama, SystemClock.elapsedRealtime());
            // Temperatura y bateria se muestran aun sin una posicion GPS valida.
            if (trama.esTemperatura() && trama.obtenerTemperaturaC() != null) {
                if (PreparadorMediciones.errorUbicacion(ultima) == null) publicarTemperatura(trama);
                else {
                    temperaturaPendiente = trama;
                    instanteTemperaturaPendiente = SystemClock.elapsedRealtime();
                    oyente.alCambiarEstado("Temperatura recibida. Esperando ubicación válida para guardarla y enviarla.");
                }
            }
            if (!trama.esOzono()) return;
            // Se recuerda la trama mientras llega la primera ubicación; no se considera enviada.
            if (ultima == null) {
                pendienteUbicacion = trama;
                instantePendienteMs = SystemClock.elapsedRealtime();
                return;
            }
            publicarSiValida(trama);
        });
    }


    /** --------------------
     * Diseño lógico: Location ubicacion --> alRecibirUbicacion() --> Ninguna (sin retorno).
     * Entrada: Location ubicacion.
     * Salida: Ninguna (sin retorno).
     * Descripción: Entrega o procesa una posición GPS recibida sin crear coordenadas ficticias.
     * -------------------- */
    @Override public void alRecibirUbicacion(Location ubicacion) {
        principal.post(() -> {
            if (!activo) return;
            ultima = ubicacion;
            oyente.alRecibirUbicacion(ubicacion);
            if (temperaturaPendiente != null) {
                long edad = SystemClock.elapsedRealtime() - instanteTemperaturaPendiente;
                if (edad < 0 || edad > MAX_ESPERA_TRAMA_MS) temperaturaPendiente = null;
                else if (PreparadorMediciones.errorUbicacion(ubicacion) == null) {
                    IBeaconParser.Resultado pendiente = temperaturaPendiente;
                    temperaturaPendiente = null;
                    publicarTemperatura(pendiente);
                }
            }
            if (pendienteUbicacion != null) {
                IBeaconParser.Resultado trama = pendienteUbicacion;
                long edad = SystemClock.elapsedRealtime() - instantePendienteMs;
                pendienteUbicacion = null;
                if (edad >= 0 && edad <= MAX_ESPERA_TRAMA_MS) publicarSiValida(trama);
            }
        });
    }


    /** --------------------
     * Diseño lógico: IBeaconParser.Resultado trama --> publicarTemperatura() --> Ninguna (sin retorno).
     * Entrada: IBeaconParser.Resultado trama.
     * Salida: Ninguna (sin retorno).
     * Descripción: Prepara una lectura solo cuando haya posición válida; evita reenviar repetidas.
     * -------------------- */
    private void publicarTemperatura(IBeaconParser.Resultado trama) {
        MedicionTemperatura medicion = preparadorTemperaturas.preparar(llavero, trama, ultima);
        if (medicion != null) oyente.alPrepararTemperatura(medicion);
    }


    /** --------------------
     * Diseño lógico: IBeaconParser.Resultado trama --> publicarSiValida() --> Ninguna (sin retorno).
     * Entrada: IBeaconParser.Resultado trama.
     * Salida: Ninguna (sin retorno).
     * Descripción: Prepara la lectura de ozono con la última ubicación y comunica la medición válida o el motivo de descarte.
     * -------------------- */
    private void publicarSiValida(IBeaconParser.Resultado trama) {
        PreparadorMediciones.Resultado r = preparador.preparar(llavero, trama, ultima);
        if (r.medicion != null) oyente.alPrepararMedicion(r.medicion, trama.rssi);
        else if (r.mensaje != null && !r.mensaje.startsWith("Anuncio BLE repetido"))
            oyente.alDescartarMedicion(r.mensaje);
    }


    /** --------------------
     * Diseño lógico: String mensaje --> alOcurrirError() --> Ninguna (sin retorno).
     * Entrada: String mensaje.
     * Salida: Ninguna (sin retorno).
     * Descripción: Notifica el error de captura al consumidor para mostrar o registrar su causa.
     * -------------------- */
    @Override public void alOcurrirError(String mensaje) { informar(mensaje); }


    /** --------------------
     * Diseño lógico: String mensaje --> informar() --> Ninguna (sin retorno).
     * Entrada: String mensaje.
     * Salida: Ninguna (sin retorno).
     * Descripción: Publica el mensaje de captura en el hilo principal mediante el oyente de estado.
     * -------------------- */
    private void informar(String mensaje) { principal.post(() -> oyente.alCambiarEstado(mensaje)); }
}
