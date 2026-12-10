/*
 * Nombre: MedicionAmbiental.java
 * Descripción: Representa una lectura inmutable de ozono geolocalizada.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 02/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Representa una lectura inmutable de ozono geolocalizada.
 */
package com.example.ozora.senda.model;

import java.util.Locale;

/** Datos preparados para REST: no implican aceptación ni envío al servidor. */
public final class MedicionAmbiental {
    public final String idLlavero;
    public final String tipo;
    public final int valorPpb;
    public final double latitud;
    public final double longitud;
    public final float precisionMetros;
    public final String fechaIso8601;
    public final int contador;



    /** --------------------
     * Diseño lógico: String idLlavero, int valorPpb, double latitud, double longitud, float precisionMetros, String fechaIso8601, int contador --> MedicionAmbiental() --> MedicionAmbiental.
     * Entrada: String idLlavero, int valorPpb, double latitud, double longitud, float precisionMetros, String fechaIso8601, int contador.
     * Salida: MedicionAmbiental.
     * Descripción: Construye una lectura inmutable con unidad ppb.
     * -------------------- */
    public MedicionAmbiental(String idLlavero, int valorPpb, double latitud, double longitud,
                             float precisionMetros, String fechaIso8601, int contador) {
        this.idLlavero = idLlavero;
        this.tipo = "O3";
        this.valorPpb = valorPpb;
        this.latitud = latitud;
        this.longitud = longitud;
        this.precisionMetros = precisionMetros;
        this.fechaIso8601 = fechaIso8601;
        this.contador = contador;
    }



    /** --------------------
     * Diseño lógico: ninguna --> convertirAPpm() --> double.
     * Entrada: ninguna.
     * Salida: double.
     * Descripción: Obtiene la equivalencia para la interfaz; se conservan ppb en el modelo.
     * -------------------- */
    public double convertirAPpm() { return valorPpb / 1000.0; }



    /** --------------------
     * Diseño lógico: ninguna --> resumen() --> String.
     * Entrada: ninguna.
     * Salida: String.
     * Descripción: Resumen local; nunca imprime credenciales.
     * -------------------- */
    public String resumen() {
        return String.format(Locale.ROOT, "%s: %d ppb (%.3f ppm) | %.6f, %.6f | ±%.1f m | %s",
                idLlavero, valorPpb, convertirAPpm(), latitud, longitud, precisionMetros, fechaIso8601);
    }
}
