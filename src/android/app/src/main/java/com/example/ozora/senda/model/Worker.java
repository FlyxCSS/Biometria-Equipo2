/*
 * Nombre: Worker.java
 * Descripción: Representa la identidad del trabajador, su parque y su organización obtenidos del servidor.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de Worker con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.model;

public final class Worker {
    public final int id, parkId;
    public final String name;


    /** --------------------
     * Diseño lógico: int id, int parkId, String name --> Worker() --> Worker.
     * Entrada: int id, int parkId, String name.
     * Salida: Worker.
     * Descripción: Inicializa id, parkId, name con las dependencias y valores recibidos.
     * -------------------- */
    public Worker(int id, int parkId, String name) {
        this.id = id;
        this.parkId = parkId;
        this.name = name;
    }
}
