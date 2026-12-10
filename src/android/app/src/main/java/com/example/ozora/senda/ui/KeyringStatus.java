/*
 * Nombre: KeyringStatus.java
 * Descripción: Determina si la recepción BLE pertenece al recorrido y al periodo de vigencia actuales.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de KeyringStatus con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.ui;

/** Un llavero seleccionado no implica estar recibiendo sus anuncios BLE. */
public final class KeyringStatus {

    /** --------------------
     * Diseño lógico: ninguna --> KeyringStatus() --> KeyringStatus.
     * Entrada: ninguna.
     * Salida: KeyringStatus.
     * Descripción: Impide instanciar directamente esta clase de utilidades.
     * -------------------- */
    private KeyringStatus() {}

    /** --------------------
     * Diseño lógico: boolean active, long route, long captureRoute, long lastAdvertisement, long now, int timeoutSeconds --> receiving() --> boolean.
     * Entrada: boolean active, long route, long captureRoute, long lastAdvertisement, long now, int timeoutSeconds.
     * Salida: boolean.
     * Descripción: Exige recorrido activo y recepción vigente del servicio actual para indicar que el llavero recibe.
     * -------------------- */
    public static boolean receiving(boolean active, long route, long captureRoute,
                                    long lastAdvertisement, long now, int timeoutSeconds) {
        long age = now - lastAdvertisement;
        return active && route > 0 && route == captureRoute && lastAdvertisement > 0
                && age >= 0 && age < timeoutSeconds * 1000L;
    }
}
