/*
 * Nombre: RouteSync.java
 * Descripción: Envía recorridos finalizados y conserva sus puntos hasta la confirmación del servidor.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Envía recorridos finalizados y conserva sus puntos hasta la confirmación del servidor.
 */

package com.example.ozora.senda.network;

import android.content.Context;
import android.content.SharedPreferences;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import com.example.ozora.senda.auth.SessionManager;
import org.json.JSONArray;
import org.json.JSONObject;
import java.util.UUID;

final class RouteSync {
    /** --------------------
     * Diseño lógico: ninguna --> RouteSync() --> Instancia de RouteSync.
     * Entrada: ninguna.
     * Salida: Instancia de RouteSync.
     * Descripción: Impide instanciar directamente esta clase de utilidades.
     * -------------------- */
    private RouteSync() {}

    /** --------------------
     * Diseño lógico: Context contexto, SQLiteDatabase db, LogicaFake logica, SessionManager sesion --> enviar() --> int.
     * Entrada: Context contexto, SQLiteDatabase db, LogicaFake logica, SessionManager sesion.
     * Salida: int.
     * Descripción: Rutas confirmadas; no envía rutas reconstruidas ni de otra cuenta.
     * -------------------- */
    static int enviar(Context contexto, SQLiteDatabase db, LogicaFake logica, SessionManager sesion) throws Exception {
        db.execSQL("CREATE TABLE IF NOT EXISTS ruta_exportada(ruta INTEGER PRIMARY KEY)");
        SharedPreferences preferencias=contexto.getSharedPreferences("senda-rutas-sync",Context.MODE_PRIVATE);
        String origen=preferencias.getString("origen",null);
        if(origen==null) { origen=UUID.randomUUID().toString(); if(!preferencias.edit().putString("origen",origen).commit()) throw new java.io.IOException("No se pudo guardar la identidad local de las rutas."); }
        int enviadas=0;
        try(Cursor rutas=db.rawQuery("SELECT r.id,r.inicio,r.fin,r.sensor FROM ruta r WHERE r.usuario=? AND r.parque=? AND r.fin IS NOT NULL AND r.servidor=0 AND NOT EXISTS(SELECT 1 FROM ruta_exportada e WHERE e.ruta=r.id) ORDER BY r.id",
            new String[]{String.valueOf(sesion.worker.id),String.valueOf(sesion.worker.parkId)})) {
            while(rutas.moveToNext()) {
                if(SessionManager.current()!=sesion) return enviadas;
                long id=rutas.getLong(0),inicio=rutas.getLong(1),fin=rutas.getLong(2);String sensor=rutas.isNull(3)?null:rutas.getString(3);
                if(sensor!=null && !sensor.matches("S-[0-9]{3,6}")) continue;
                JSONArray puntos=new JSONArray();
                try(Cursor c=db.rawQuery("SELECT lat,lon,fecha,segmento FROM punto WHERE ruta=? AND fecha>=? AND fecha<=? ORDER BY fecha,id",new String[]{""+id,""+inicio,""+fin})) {
                    while(c.moveToNext()) {
                        if(puntos.length()>=20000) throw new java.io.IOException("La ruta supera las 20000 posiciones; permanece guardada en el móvil.");
                        puntos.put(new JSONObject().put("latitud",c.getDouble(0)).put("longitud",c.getDouble(1)).put("fecha",c.getLong(2)).put("segmento",c.getLong(3)));
                    }
                }
                // Sin ninguna posición GPS no hay recorrido que mostrar en el panel: se queda solo en el móvil.
                if(puntos.length()==0) continue;
                JSONObject respuesta=logica.guardarRecorrido(sesion.token,new JSONObject().put("clave_cliente",origen+":"+id).put("inicio",inicio).put("fin",fin).put("sensor",sensor==null?JSONObject.NULL:sensor).put("puntos",puntos));
                if(!respuesta.optBoolean("guardada")) throw new java.io.IOException("El servidor no ha confirmado el recorrido.");
                db.execSQL("INSERT OR IGNORE INTO ruta_exportada(ruta) VALUES (?)",new Object[]{id});enviadas++;
            }
        }
        return enviadas;
    }
}
