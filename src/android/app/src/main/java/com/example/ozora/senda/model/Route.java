/*
 * Nombre: Route.java
 * Descripción: Representa un recorrido local con propietario, tiempos, estado y estadísticas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de Route con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.model;

public final class Route {
    public final long id, start;
    public final Long end;
    public final double meters, mean;
    public final String sensor;
    public final int count, minimum, maximum;


    /** --------------------
     * Diseño lógico: long id, long start, Long end, double meters, String sensor, int count, double mean, int minimum, int maximum --> Route() --> Route.
     * Entrada: long id, long start, Long end, double meters, String sensor, int count, double mean, int minimum, int maximum.
     * Salida: Route.
     * Descripción: Inicializa id, start, end, meters, sensor, count, mean, minimum, maximum con las dependencias y valores recibidos.
     * -------------------- */
    public Route(long id, long start, Long end, double meters, String sensor, int count,
                 double mean, int minimum, int maximum) {
        this.id = id;
        this.start = start;
        this.end = end;
        this.meters = meters;
        this.sensor = sensor;
        this.count = count;
        this.mean = mean;
        this.minimum = minimum;
        this.maximum = maximum;
    }
}
