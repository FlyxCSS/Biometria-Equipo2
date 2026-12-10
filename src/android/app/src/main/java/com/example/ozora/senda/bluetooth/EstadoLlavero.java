/*
 * Nombre: EstadoLlavero.java
 * Descripción: Conserva por dispositivo la última telemetría y determina su vigencia sin inventar batería o temperatura.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de EstadoLlavero con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.bluetooth;

/** Ultimas lecturas BLE en memoria, por llavero y con caducidad. No inventa mediciones. */
public final class EstadoLlavero {
    public static final EstadoLlavero COMPARTIDO = new EstadoLlavero();
    public static final long VIGENCIA_MS = 30_000L;
    private String sensor;
    private Double temperatura;
    private Integer bateria;
    private long instanteTemperatura = -1, instanteBateria = -1;

    /** --------------------
     * Diseño lógico: ninguna --> reiniciar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Descarta dispositivo, valores y marcas de tiempo de la telemetría compartida.
     * -------------------- */
    public synchronized void reiniciar() {
        sensor = null; temperatura = null; bateria = null;
        instanteTemperatura = instanteBateria = -1;
    }

    /** --------------------
     * Diseño lógico: IBeaconParser.Resultado trama, long ahora --> actualizar() --> Ninguna (sin retorno).
     * Entrada: IBeaconParser.Resultado trama, long ahora.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cambia de dispositivo cuando es necesario y conserva temperatura o batería con su instante de recepción.
     * -------------------- */
    public synchronized void actualizar(IBeaconParser.Resultado trama, long ahora) {
        if (trama == null || trama.nombreBle == null || ahora < 0) return;
        if (!trama.nombreBle.equalsIgnoreCase(sensor)) { reiniciar(); sensor = trama.nombreBle; }
        if (trama.esTemperatura()) { temperatura = trama.obtenerTemperaturaC(); instanteTemperatura = ahora; }
        if (trama.esBateria()) { bateria = trama.obtenerBateriaPorcentaje(); instanteBateria = ahora; }
    }

    /** --------------------
     * Diseño lógico: String seleccionado, long instante, long ahora --> vigente() --> boolean.
     * Entrada: String seleccionado, long instante, long ahora.
     * Salida: boolean.
     * Descripción: Devuelve seleccionado != null && seleccionado.equalsIgnoreCase(sensor) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private boolean vigente(String seleccionado, long instante, long ahora) {
        return seleccionado != null && seleccionado.equalsIgnoreCase(sensor)
                && instante >= 0 && ahora >= instante && ahora - instante <= VIGENCIA_MS;
    }

    /** --------------------
     * Diseño lógico: String seleccionado, long ahora --> temperatura() --> Double.
     * Entrada: String seleccionado, long ahora.
     * Salida: Double.
     * Descripción: Devuelve vigente(seleccionado, instanteTemperatura, ahora) ? temperatura : null calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public synchronized Double temperatura(String seleccionado, long ahora) {
        return vigente(seleccionado, instanteTemperatura, ahora) ? temperatura : null;
    }

    /** --------------------
     * Diseño lógico: String seleccionado, long ahora --> bateria() --> Integer.
     * Entrada: String seleccionado, long ahora.
     * Salida: Integer.
     * Descripción: Devuelve vigente(seleccionado, instanteBateria, ahora) ? bateria : null calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public synchronized Integer bateria(String seleccionado, long ahora) {
        return vigente(seleccionado, instanteBateria, ahora) ? bateria : null;
    }
}
