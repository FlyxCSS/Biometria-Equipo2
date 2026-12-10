/*
 * Nombre: RoutePoint.java
 * Descripción: Representa una posición de un recorrido con fecha, coordenadas y segmento.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de RoutePoint con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.model;

public final class RoutePoint {
    public final double latitude, longitude;
    public final long segment;


    /** --------------------
     * Diseño lógico: double latitude, double longitude, long segment --> RoutePoint() --> RoutePoint.
     * Entrada: double latitude, double longitude, long segment.
     * Salida: RoutePoint.
     * Descripción: Inicializa latitude, longitude, segment con las dependencias y valores recibidos.
     * -------------------- */
    public RoutePoint(double latitude, double longitude, long segment) {
        this.latitude = latitude;
        this.longitude = longitude;
        this.segment = segment;
    }
}
