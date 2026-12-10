/*
 * Nombre: SendaApplication.java
 * Descripción: Inicializa el contexto de aplicación y la restauración de la sesión cifrada antes de abrir pantallas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de SendaApplication con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda;

import android.app.Application;
import com.example.ozora.senda.auth.SessionManager;

/** Restaura la sesión antes de abrir actividades o servicios. */
public final class SendaApplication extends Application {

    /** --------------------
     * Diseño lógico: ninguna --> onCreate() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Inicializa la pantalla o componente, recupera su estado y conecta sus controles y dependencias.
     * -------------------- */
    @Override public void onCreate() {
        super.onCreate();
        SessionManager.initialize(this);
    }
}
