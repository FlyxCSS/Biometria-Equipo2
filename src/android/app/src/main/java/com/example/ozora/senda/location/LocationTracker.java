/*
 * Nombre: LocationTracker.java
 * Descripción: Solicita posiciones recientes aunque el teléfono permanezca quieto.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Solicita posiciones recientes aunque el teléfono permanezca quieto.
 */
package com.example.ozora.senda.location;

import android.Manifest;
import android.content.Context;
import android.content.pm.PackageManager;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.Looper;

/** Obtención de ubicaciones; la Activity gestiona los permisos y el ciclo de vida. */
public final class LocationTracker implements LocationListener {
    public interface Oyente {
                /** --------------------
                 * Diseño lógico: Location ubicacion --> alRecibirUbicacion() --> Ninguna (sin retorno).
                 * Entrada: Location ubicacion.
                 * Salida: Ninguna (sin retorno).
                 * Descripción: Entrega al consumidor una posición recibida por el rastreador.
                 * -------------------- */
        void alRecibirUbicacion(Location ubicacion);
                /** --------------------
                 * Diseño lógico: String mensaje --> alOcurrirError() --> Ninguna (sin retorno).
                 * Entrada: String mensaje.
                 * Salida: Ninguna (sin retorno).
                 * Descripción: Entrega al consumidor la causa por la que no puede obtenerse ubicación.
                 * -------------------- */
        void alOcurrirError(String mensaje);
    }

    private final Context contexto;
    private final LocationManager gestor;
    private final Oyente oyente;
    private boolean activo;

        /** --------------------
         * Diseño lógico: Context contexto, Oyente oyente --> LocationTracker() --> LocationTracker.
         * Entrada: Context contexto, Oyente oyente.
         * Salida: LocationTracker.
         * Descripción: Inicializa contexto, oyente, gestor con las dependencias y valores recibidos.
         * -------------------- */
    public LocationTracker(Context contexto, Oyente oyente) {
        this.contexto = contexto.getApplicationContext();
        this.oyente = oyente;
        this.gestor = (LocationManager) this.contexto.getSystemService(Context.LOCATION_SERVICE);
    }

        /** --------------------
         * Diseño lógico: ninguna --> iniciar() --> boolean.
         * Entrada: ninguna.
         * Salida: boolean.
         * Descripción: Registra actualizaciones GPS/red cada dos segundos sin exigir desplazamiento; informa si faltan permiso o proveedores.
         * -------------------- */
    public boolean iniciar() {
        if (activo) return true;
        if (gestor == null) {
            oyente.alOcurrirError("Servicio de ubicación no disponible.");
            return false;
        }
        if (contexto.checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION)
                != PackageManager.PERMISSION_GRANTED) {
            oyente.alOcurrirError("Concede ubicación precisa en los permisos de SENDA.");
            return false;
        }

        try {
            boolean gps = gestor.isProviderEnabled(LocationManager.GPS_PROVIDER);
            boolean red = gestor.isProviderEnabled(LocationManager.NETWORK_PROVIDER);
            if (!gps && !red) {
                oyente.alOcurrirError("Activa Ubicación en los ajustes del móvil.");
                return false;
            }

            // Refrescar también estando quieto: cada lectura BLE exige una posición reciente.
            // El servicio filtra por separado los puntos que no añaden distancia al recorrido.
            if (red) {
                gestor.requestLocationUpdates(LocationManager.NETWORK_PROVIDER,
                        2000L, 0f, this, Looper.getMainLooper());
                activo = true;
            }
            if (gps) {
                gestor.requestLocationUpdates(LocationManager.GPS_PROVIDER,
                        2000L, 0f, this, Looper.getMainLooper());
                activo = true;
            }
            return activo;
        } catch (SecurityException ex) {
            detener();
            oyente.alOcurrirError("Android ha denegado el permiso de ubicación precisa.");
            return false;
        } catch (IllegalArgumentException ex) {
            detener();
            oyente.alOcurrirError("No se pudo iniciar el proveedor de ubicación.");
            return false;
        }
    }

        /** --------------------
         * Diseño lógico: ninguna --> detener() --> Ninguna (sin retorno).
         * Entrada: ninguna.
         * Salida: Ninguna (sin retorno).
         * Descripción: Cancela las actualizaciones de todos los proveedores y marca el rastreador como detenido.
         * -------------------- */
    public void detener() {
        if (gestor != null) {
            try { gestor.removeUpdates(this); }
            catch (SecurityException ignored) { }
        }
        activo = false;
    }

        /** --------------------
         * Diseño lógico: Location ubicacion --> onLocationChanged() --> Ninguna (sin retorno).
         * Entrada: Location ubicacion.
         * Salida: Ninguna (sin retorno).
         * Descripción: Reenvía la nueva posición únicamente cuando el rastreador está activo y la posición existe.
         * -------------------- */
    @Override public void onLocationChanged(Location ubicacion) {
        if (activo && ubicacion != null) oyente.alRecibirUbicacion(ubicacion);
    }

        /** --------------------
         * Diseño lógico: String proveedor --> onProviderDisabled() --> Ninguna (sin retorno).
         * Entrada: String proveedor.
         * Salida: Ninguna (sin retorno).
         * Descripción: Comprueba ambos proveedores y avisa si ya no queda ninguno habilitado.
         * -------------------- */
    @Override public void onProviderDisabled(String proveedor) {
        boolean gps = gestor.isProviderEnabled(LocationManager.GPS_PROVIDER);
        boolean red = gestor.isProviderEnabled(LocationManager.NETWORK_PROVIDER);
        if (!gps && !red) oyente.alOcurrirError("Ubicación desactivada. Actívala en Ajustes.");
    }
}
