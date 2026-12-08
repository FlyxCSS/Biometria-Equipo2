/*
 * Nombre: RouteManager.java
 * Descripción: Persiste recorridos, posiciones, O3 y temperatura en SQLite.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 03/11/2026.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Persiste recorridos, posiciones, O3 y temperatura en SQLite.
 */
package com.example.ozora.senda.routes;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;
import android.location.Location;
import android.os.SystemClock;
import com.example.ozora.senda.model.*;
import java.util.ArrayList;
import java.util.List;

public final class RouteManager extends SQLiteOpenHelper {

    /** --------------------
     * Diseño lógico: context: Entorno --> RouteManager() -->
     * RouteManager <--
     * Descripción: Construye RouteManager. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public RouteManager(Context context) { this(context, "recorridos.db"); }

    /** --------------------
     * Diseño lógico: context: Entorno, archivo: Text --> RouteManager() -->
     * RouteManager <--
     * Descripción: Construye RouteManager. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public RouteManager(Context context,String archivo) { super(context,archivo,null,6); }

    /** --------------------
     * Diseño lógico: db: DepositoLocal --> onCreate() -->
     * Descripción: On Create. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    @Override public void onCreate(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE ruta(id INTEGER PRIMARY KEY, usuario INTEGER NOT NULL, parque INTEGER NOT NULL, sensor TEXT, inicio INTEGER NOT NULL, fin INTEGER, metros REAL DEFAULT 0, servidor INTEGER NOT NULL DEFAULT 0)");
        db.execSQL("CREATE UNIQUE INDEX ruta_activa ON ruta(usuario) WHERE fin IS NULL");
        db.execSQL("CREATE TABLE punto(id INTEGER PRIMARY KEY, ruta INTEGER, lat REAL, lon REAL, fecha INTEGER, segmento INTEGER)");
        db.execSQL("CREATE INDEX puntos_ruta ON punto(ruta,id)");
        db.execSQL("CREATE TABLE lectura(id INTEGER PRIMARY KEY, ruta INTEGER, ppb INTEGER, fecha TEXT, lat REAL, lon REAL, contador INTEGER, nombre_micro TEXT, enviado INTEGER NOT NULL DEFAULT 0, error_envio TEXT)");
        db.execSQL("CREATE INDEX lecturas_ruta ON lectura(ruta,id)");
        crearTemperaturas(db);
    }


    /** --------------------
     * Diseño lógico: db: DepositoLocal, oldVersion: Z, newVersion: Z --> onUpgrade() -->
     * Descripción: Conserva el histórico; las lecturas antiguas sin identidad no se envían automáticamente
     * -------------------- */
    @Override public void onUpgrade(SQLiteDatabase db,int oldVersion,int newVersion) {
        if(oldVersion<3) crearTemperaturas(db);
        if(oldVersion<2) {
            db.execSQL("ALTER TABLE lectura ADD COLUMN nombre_micro TEXT");
            db.execSQL("ALTER TABLE lectura ADD COLUMN enviado INTEGER NOT NULL DEFAULT 0");
            db.execSQL("ALTER TABLE lectura ADD COLUMN error_envio TEXT");
        }
        if(oldVersion>=3 && oldVersion<4) {
            db.execSQL("ALTER TABLE temperatura ADD COLUMN nombre_micro TEXT");
            db.execSQL("ALTER TABLE temperatura ADD COLUMN enviado INTEGER NOT NULL DEFAULT 0");
            db.execSQL("ALTER TABLE temperatura ADD COLUMN error_envio TEXT");
        }
        if(oldVersion>=3 && oldVersion<5) {
            db.execSQL("ALTER TABLE temperatura ADD COLUMN lat REAL");
            db.execSQL("ALTER TABLE temperatura ADD COLUMN lon REAL");
        }
        if(oldVersion<6) {
            // servidor=1: recorrido reconstruido desde la cuenta; se rehace en cada descarga.
            db.execSQL("ALTER TABLE ruta ADD COLUMN servidor INTEGER NOT NULL DEFAULT 0");
            // Los recorridos de demostración que se insertaron a mano en el móvil nunca llegaron al
            // servidor (DEMO-S-001 no es un identificador BLE válido). Ahora las simuladas viven en la cuenta.
            db.execSQL("DELETE FROM lectura WHERE ruta IN (SELECT id FROM ruta WHERE sensor='DEMO-S-001')");
            db.execSQL("DELETE FROM temperatura WHERE ruta IN (SELECT id FROM ruta WHERE sensor='DEMO-S-001')");
            db.execSQL("DELETE FROM punto WHERE ruta IN (SELECT id FROM ruta WHERE sensor='DEMO-S-001')");
            db.execSQL("DELETE FROM ruta WHERE sensor='DEMO-S-001'");
        }
    }

    /** Lectura confirmada en el servidor, tal como la devuelve el historial de la cuenta. */
    public static final class LecturaServidor {
        public final String fecha, nombreMicro;
        public final double valor, lat, lon;
        public final long instante;
        public LecturaServidor(String fecha, String nombreMicro, double valor, double lat, double lon) {
            this.fecha=fecha; this.nombreMicro=nombreMicro; this.valor=valor; this.lat=lat; this.lon=lon;
            this.instante=milisegundos(fecha);
        }

        /** Convierte "2026-12-01T09:00:00.000Z" a milisegundos (java.time no existe en API 24-25). */
        private static long milisegundos(String fecha) {
            java.text.SimpleDateFormat formato=new java.text.SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSS'Z'",java.util.Locale.ROOT);
            formato.setTimeZone(java.util.TimeZone.getTimeZone("UTC"));
            try { return formato.parse(fecha).getTime(); }
            catch(java.text.ParseException error) { throw new IllegalArgumentException("Fecha inválida: "+fecha,error); }
        }
    }

    /** Pausa máxima entre lecturas de un mismo recorrido al reconstruirlo desde el servidor. */
    private static final long PAUSA_RECORRIDO = 10 * 60_000L;

    /** --------------------
     * Diseño lógico: worker: Worker, ozono: [LecturaServidor], temperaturas: [LecturaServidor] --> importarDelServidor() -->
     * Z <--
     * Descripción: Sustituye los recorridos descargados de la cuenta por los del servidor. Omite lo que ya
     * está en este móvil (capturado aquí) y agrupa el resto en recorridos por pausas de más de 10 minutos.
     * Devuelve cuántos recorridos quedan reconstruidos.
     * -------------------- */
    public int importarDelServidor(Worker worker, List<LecturaServidor> ozono, List<LecturaServidor> temperaturas) {
        SQLiteDatabase db=getWritableDatabase();
        String usuario=String.valueOf(worker.id), parque=String.valueOf(worker.parkId);
        db.beginTransaction();
        try {
            String deCuenta="SELECT id FROM ruta WHERE usuario=? AND parque=? AND servidor=1";
            db.execSQL("DELETE FROM lectura WHERE ruta IN ("+deCuenta+")",new Object[]{usuario,parque});
            db.execSQL("DELETE FROM temperatura WHERE ruta IN ("+deCuenta+")",new Object[]{usuario,parque});
            db.execSQL("DELETE FROM punto WHERE ruta IN ("+deCuenta+")",new Object[]{usuario,parque});
            db.execSQL("DELETE FROM ruta WHERE usuario=? AND parque=? AND servidor=1",new Object[]{usuario,parque});
            java.util.Set<String> locales=new java.util.HashSet<>();
            try(Cursor c=db.rawQuery("SELECT l.fecha,l.nombre_micro FROM lectura l JOIN ruta r ON r.id=l.ruta WHERE r.usuario=? AND r.parque=?",
                    new String[]{usuario,parque})) {
                while(c.moveToNext()) locales.add(c.getString(0)+"|"+c.getString(1));
            }
            List<LecturaServidor> pendientes=new ArrayList<>();
            for(LecturaServidor l:ozono) if(!locales.contains(l.fecha+"|"+l.nombreMicro)) pendientes.add(l);
            pendientes.sort((a,b)->Long.compare(a.instante,b.instante));
            List<LecturaServidor> temps=new ArrayList<>(temperaturas);
            temps.sort((a,b)->Long.compare(a.instante,b.instante));
            int creados=0, t=0, i=0;
            while(i<pendientes.size()) {
                int j=i+1;
                while(j<pendientes.size() && pendientes.get(j).instante-pendientes.get(j-1).instante<=PAUSA_RECORRIDO
                        && pendientes.get(j).nombreMicro.equals(pendientes.get(i).nombreMicro)) j++;
                LecturaServidor primera=pendientes.get(i), ultima=pendientes.get(j-1);
                ContentValues v=new ContentValues();
                v.put("usuario",worker.id); v.put("parque",worker.parkId); v.put("sensor",primera.nombreMicro);
                v.put("inicio",primera.instante); v.put("fin",ultima.instante); v.put("servidor",1);
                long ruta=db.insertOrThrow("ruta",null,v);
                double metros=0;
                for(int k=i;k<j;k++) {
                    LecturaServidor l=pendientes.get(k);
                    if(k>i) {
                        float[] d=new float[1];
                        LecturaServidor p=pendientes.get(k-1);
                        Location.distanceBetween(p.lat,p.lon,l.lat,l.lon,d);
                        metros+=d[0];
                    }
                    db.execSQL("INSERT INTO punto(ruta,lat,lon,fecha,segmento) VALUES (?,?,?,?,0)",
                            new Object[]{ruta,l.lat,l.lon,l.instante});
                    db.execSQL("INSERT INTO lectura(ruta,ppb,fecha,lat,lon,contador,nombre_micro,enviado) VALUES (?,?,?,?,?,?,?,1)",
                            new Object[]{ruta,(int)Math.round(l.valor),l.fecha,l.lat,l.lon,k-i+1,l.nombreMicro});
                }
                db.execSQL("UPDATE ruta SET metros=? WHERE id=?",new Object[]{metros,ruta});
                // Temperaturas del mismo llavero capturadas durante el recorrido (con un minuto de margen).
                while(t<temps.size() && temps.get(t).instante<primera.instante-60_000L) t++;
                for(int k=t;k<temps.size() && temps.get(k).instante<=ultima.instante+60_000L;k++) {
                    LecturaServidor l=temps.get(k);
                    if(!l.nombreMicro.equals(primera.nombreMicro)) continue;
                    db.execSQL("INSERT INTO temperatura(ruta,valor,fecha,nombre_micro,lat,lon,enviado) VALUES (?,?,?,?,?,?,1)",
                            new Object[]{ruta,(int)Math.round(l.valor*100),l.fecha,l.nombreMicro,l.lat,l.lon});
                }
                creados++;
                i=j;
            }
            db.setTransactionSuccessful();
            return creados;
        } finally { db.endTransaction(); }
    }


    /** --------------------
     * Diseño lógico: db: DepositoLocal --> crearTemperaturas() -->
     * Descripción: Crear Temperaturas. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    private void crearTemperaturas(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE temperatura(id INTEGER PRIMARY KEY, ruta INTEGER NOT NULL, valor INTEGER NOT NULL, fecha TEXT NOT NULL, lat REAL, lon REAL, nombre_micro TEXT, enviado INTEGER NOT NULL DEFAULT 0, error_envio TEXT)");
        db.execSQL("CREATE INDEX temperaturas_ruta ON temperatura(ruta,id)");
    }

    /** --------------------
     * Diseño lógico: ruta: Z, m: MedicionTemperatura --> temperatura() -->
     * Descripción: Temperatura. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public void temperatura(long ruta, MedicionTemperatura m) {
        if (m.centesimas < -4000 || m.centesimas > 5000
                || !Double.isFinite(m.latitud) || !Double.isFinite(m.longitud)
                || Math.abs(m.latitud)>90 || Math.abs(m.longitud)>180)
            throw new IllegalArgumentException("Temperatura o coordenadas inválidas");
        getWritableDatabase().execSQL("INSERT INTO temperatura(ruta,valor,fecha,nombre_micro,lat,lon) VALUES (?,?,?,?,?,?)",
                new Object[]{ruta,m.centesimas,m.fechaIso8601,m.idLlavero,m.latitud,m.longitud});
    }

    /** --------------------
     * Diseño lógico: worker: Worker, ruta: Z, limite: Z, offset: Z --> temperaturasRuta() -->
     * Cursor <--
     * Descripción: Temperaturas Ruta. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor temperaturasRuta(Worker worker,long ruta,int limite,int offset) {
        return getReadableDatabase().rawQuery("SELECT t.valor,t.fecha,t.lat,t.lon FROM temperatura t JOIN ruta r ON r.id=t.ruta WHERE r.usuario=? AND r.parque=? AND r.id=? ORDER BY t.id LIMIT ? OFFSET ?",
            new String[]{""+worker.id,""+worker.parkId,""+ruta,""+limite,""+offset});
    }

    /** --------------------
     * Diseño lógico: usuario: Z, parque: Z, sensor: Text --> iniciar() -->
     * Z <--
     * Descripción: Iniciar. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public long iniciar(int usuario,int parque,String sensor) {
        ContentValues v = new ContentValues();
        v.put("usuario",usuario); v.put("parque",parque); v.put("sensor",sensor);
        v.put("inicio",System.currentTimeMillis());
        return getWritableDatabase().insertOrThrow("ruta",null,v);
    }

    /** --------------------
     * Diseño lógico: id: Z --> finalizar() -->
     * Descripción: Finalizar. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public void finalizar(long id) {
        getWritableDatabase().execSQL("UPDATE ruta SET fin=MAX(inicio,?) WHERE id=? AND fin IS NULL",
                new Object[]{System.currentTimeMillis(),id});
    }

    /** --------------------
     * Diseño lógico: p: Posicion --> util() --x
     * B <--
     * Descripción: Util. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    static boolean util(Location p) {
        long edad = SystemClock.elapsedRealtimeNanos() - p.getElapsedRealtimeNanos();
        return p.hasAccuracy() && p.getAccuracy() >= 0 && p.getAccuracy() <= 50
                && edad >= 0 && edad <= 30_000_000_000L
                && Math.abs(p.getLatitude()) <= 90 && Math.abs(p.getLongitude()) <= 180;
    }

    /** --------------------
     * Diseño lógico: id: Z, p: Posicion, segmento: Z, distancia: R --> punto() -->
     * Descripción: Punto. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public void punto(long id, Location p,long segmento,float distancia) {
        SQLiteDatabase db=getWritableDatabase();
        db.beginTransaction();
        try {
            db.execSQL("INSERT INTO punto(ruta,lat,lon,fecha,segmento) VALUES (?,?,?,?,?)",
                    new Object[]{id,p.getLatitude(),p.getLongitude(),p.getTime(),segmento});
            db.execSQL("UPDATE ruta SET metros=metros+? WHERE id=?",new Object[]{distancia,id});
            db.setTransactionSuccessful();
        } finally { db.endTransaction(); }
    }


    /** --------------------
     * Diseño lógico: id: Z, m: MedicionAmbiental --> lectura() -->
     * Descripción: Lectura. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public void lectura(long id, MedicionAmbiental m) {
        getWritableDatabase().execSQL(
                "INSERT INTO lectura(ruta,ppb,fecha,lat,lon,contador,nombre_micro,enviado) VALUES (?,?,?,?,?,?,?,0)",
                new Object[]{id, m.valorPpb, m.fechaIso8601, m.latitud, m.longitud, m.contador, m.idLlavero});
    }


    /** --------------------
     * Diseño lógico: usuario: Z, parque: Z --> resumen() -->
     * Cursor <--
     * Descripción: Resumen. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor resumen(int usuario,int parque) {
        return getReadableDatabase().rawQuery("SELECT r.id,inicio,fin,metros,sensor,COUNT(l.id),AVG(ppb),MIN(ppb),MAX(ppb) FROM (SELECT * FROM ruta WHERE usuario=? AND parque=? ORDER BY (fin IS NULL) DESC,inicio DESC,id DESC LIMIT 1) r LEFT JOIN lectura l ON l.ruta=r.id GROUP BY r.id",
                new String[]{String.valueOf(usuario),String.valueOf(parque)});
    }

    /** --------------------
     * Diseño lógico: ruta: Z --> ultima() -->
     * Cursor <--
     * Descripción: Ultima. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor ultima(long ruta) {
        return getReadableDatabase().rawQuery(
                "SELECT ppb,fecha FROM lectura WHERE ruta=? ORDER BY id DESC LIMIT 1",
                new String[]{String.valueOf(ruta)});
    }


    /** --------------------
     * Diseño lógico: trabajador: Worker --> estadoEnvios() -->
     * Text <--
     * Descripción: Cuenta solo lecturas con identidad del usuario y parque actuales
     * -------------------- */
    public String estadoEnvios(Worker trabajador) {
        try(Cursor c=getReadableDatabase().rawQuery("SELECT SUM(CASE WHEN l.enviado=0 THEN 1 ELSE 0 END),"
                + "SUM(CASE WHEN l.enviado=2 THEN 1 ELSE 0 END) FROM (SELECT ruta,nombre_micro,enviado FROM lectura UNION ALL SELECT ruta,nombre_micro,enviado FROM temperatura WHERE lat IS NOT NULL AND lon IS NOT NULL) l JOIN ruta r ON r.id=l.ruta "
                + "WHERE r.usuario=? AND r.parque=? AND l.nombre_micro IS NOT NULL",
                new String[]{String.valueOf(trabajador.id),String.valueOf(trabajador.parkId)})) {
            c.moveToFirst();
            return c.getInt(0)+" pendientes · "+c.getInt(1)+" rechazadas (conservadas localmente)";
        }
    }


    /** --------------------
     * Diseño lógico: trabajador: Worker --> reintentarEnvios() -->
     * Descripción: Recupera rechazos de su propia cola tras corregir asignación o datos
     * -------------------- */
    public void reintentarEnvios(Worker trabajador) {
        getWritableDatabase().execSQL("UPDATE lectura SET enviado=0,error_envio=NULL WHERE enviado=2 "
                + "AND ruta IN (SELECT id FROM ruta WHERE usuario=? AND parque=?)",
                new Object[]{trabajador.id,trabajador.parkId});
        getWritableDatabase().execSQL("UPDATE temperatura SET enviado=0,error_envio=NULL WHERE enviado=2 "
                + "AND ruta IN (SELECT id FROM ruta WHERE usuario=? AND parque=?)",
                new Object[]{trabajador.id,trabajador.parkId});
    }

    /** --------------------
     * Diseño lógico: ruta: Z --> puntos() -->
     * [Dato] <--
     * Descripción: Puntos. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public List<RoutePoint> puntos(long ruta) {
        List<RoutePoint> puntos=new ArrayList<>();
        try(Cursor c=getReadableDatabase().rawQuery("SELECT lat,lon,segmento FROM punto WHERE ruta=? ORDER BY id", new String[]{String.valueOf(ruta)})) {
            while(c.moveToNext()) puntos.add(new RoutePoint(c.getDouble(0),c.getDouble(1),c.getLong(2)));
        }
        return puntos;
    }
    /** Páginas de solo lectura, restringidas al trabajador y parque actuales. */

    /** --------------------
     * Diseño lógico: worker: Worker, limite: Z, desplazamiento: Z --> listar() -->
     * Cursor <--
     * Descripción: Listar. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor listar(Worker worker, int limite, int desplazamiento) {
        return getReadableDatabase().rawQuery(
                "SELECT id,inicio,fin FROM ruta WHERE usuario=? AND parque=? ORDER BY inicio DESC,id DESC LIMIT ? OFFSET ?",
                new String[]{String.valueOf(worker.id), String.valueOf(worker.parkId),
                        String.valueOf(limite), String.valueOf(desplazamiento)});
    }

    /** Lecturas de la cuenta actual, agrupadas por posición y dentro del periodo UTC. */

    /** --------------------
     * Diseño lógico: worker: Worker, since: Text, until: Text --> puntosCalor() -->
     * Cursor <--
     * Descripción: Puntos Calor. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor puntosCalor(Worker worker, String since, String until) {
        return getReadableDatabase().rawQuery(
                "SELECT ROUND(l.lat,5),ROUND(l.lon,5),AVG(l.ppb) FROM lectura l JOIN ruta r ON r.id=l.ruta"
                + " WHERE r.usuario=? AND r.parque=? AND l.fecha>=? AND l.fecha<=?"
                + " AND l.lat BETWEEN -90 AND 90 AND l.lon BETWEEN -180 AND 180"
                + " GROUP BY ROUND(l.lat,5),ROUND(l.lon,5) ORDER BY MAX(l.fecha) DESC LIMIT 1500",
                new String[]{String.valueOf(worker.id),String.valueOf(worker.parkId),since,until});
    }


    /** --------------------
     * Diseño lógico: worker: Worker, since: Z, until: Z, limit: Z, offset: Z --> listarPeriodo() -->
     * Cursor <--
     * Descripción: Listar Periodo. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor listarPeriodo(Worker worker, long since, long until, int limit, int offset) {
        return getReadableDatabase().rawQuery(
                "SELECT r.id,r.inicio,r.fin,r.metros,(SELECT COUNT(*) FROM lectura l WHERE l.ruta=r.id),"
                + "(SELECT AVG(l.ppb) FROM lectura l WHERE l.ruta=r.id)," + NUMERO
                + " FROM ruta r WHERE r.usuario=? AND r.parque=? AND r.inicio>=? AND r.inicio<? AND " + CON_LECTURAS.replace("x.","r.")
                + " ORDER BY (r.fin IS NULL) DESC,r.inicio DESC,r.id DESC LIMIT ? OFFSET ?",
                new String[]{String.valueOf(worker.id),String.valueOf(worker.parkId),String.valueOf(since),
                    String.valueOf(until),String.valueOf(limit),String.valueOf(offset)});
    }

    /**
     * Recorridos que cuentan para la cuenta: el que está en curso y los que tienen lecturas. Uno
     * terminado sin lecturas nunca llega al servidor, así que solo existiría en este móvil.
     */
    private static final String CON_LECTURAS = "(x.fin IS NULL OR EXISTS(SELECT 1 FROM lectura l WHERE l.ruta=x.id))";

    /** Número de ruta de la cuenta: posición por fecha de inicio (1 = la más antigua), igual en todos los móviles. */
    private static final String NUMERO = "(SELECT COUNT(*) FROM ruta x WHERE x.usuario=r.usuario AND x.parque=r.parque AND "
            + CON_LECTURAS + " AND (x.inicio<r.inicio OR (x.inicio=r.inicio AND x.id<=r.id)))";

    /** --------------------
     * Diseño lógico: worker: Worker, id: Z --> numeroRuta() -->
     * Z <--
     * Descripción: Número visible de la ruta dentro de la cuenta (no el id interno de este móvil)
     * -------------------- */
    public int numeroRuta(Worker worker, long id) {
        try(Cursor c=getReadableDatabase().rawQuery("SELECT "+NUMERO+" FROM ruta r WHERE r.id=? AND r.usuario=? AND r.parque=?",
                new String[]{String.valueOf(id),String.valueOf(worker.id),String.valueOf(worker.parkId)})) {
            return c.moveToFirst() ? c.getInt(0) : 0;
        }
    }

    /** Muestreo acotado de puntos reales para la miniatura, conservando inicio y final. */

    /** --------------------
     * Diseño lógico: worker: Worker, routeId: Z --> vistaPrevia() -->
     * [Dato] <--
     * Descripción: Vista Previa. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public List<RoutePoint> vistaPrevia(Worker worker,long routeId) {
        List<RoutePoint> points=new ArrayList<>();
        try(Cursor cursor=getReadableDatabase().rawQuery(
                "SELECT p.lat,p.lon,p.segmento FROM punto p JOIN ruta r ON r.id=p.ruta"
                + " WHERE r.id=? AND r.usuario=? AND r.parque=? ORDER BY p.id",
                new String[]{String.valueOf(routeId),String.valueOf(worker.id),String.valueOf(worker.parkId)})) {
            int count=cursor.getCount();
            if(count==0) return points;
            int step=Math.max(1,(int)Math.ceil((count-1)/149.0));
            for(int index=0;index<count;index+=step) {
                cursor.moveToPosition(index);
                points.add(new RoutePoint(cursor.getDouble(0),cursor.getDouble(1),cursor.getLong(2)));
            }
            if((count-1)%step!=0) {
                cursor.moveToLast();
                points.add(new RoutePoint(cursor.getDouble(0),cursor.getDouble(1),cursor.getLong(2)));
            }
        }
        return points;
    }


    /** --------------------
     * Diseño lógico: worker: Worker --> ultimaConEnvio() -->
     * Cursor <--
     * Descripción: Ultima Con Envio. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor ultimaConEnvio(Worker worker) {
        return getReadableDatabase().rawQuery(
                "SELECT l.ppb,l.fecha,COALESCE(l.nombre_micro,r.sensor),l.enviado FROM lectura l"
                + " JOIN ruta r ON r.id=l.ruta WHERE r.usuario=? AND r.parque=? ORDER BY l.fecha DESC,l.id DESC LIMIT 1",
                new String[]{String.valueOf(worker.id),String.valueOf(worker.parkId)});
    }


    /** --------------------
     * Diseño lógico: worker: Worker, sensor: Text, limite: Z, desplazamiento: Z --> historial() -->
     * Cursor <--
     * Descripción: Historial. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor historial(Worker worker, String sensor, int limite, int desplazamiento) {
        String identidad = "COALESCE(l.nombre_micro,r.sensor)";
        String sql = "SELECT l.ppb,l.fecha," + identidad + ",r.id,l.enviado,l.error_envio,l.lat,l.lon FROM lectura l JOIN ruta r ON r.id=l.ruta"
                + " WHERE r.usuario=? AND r.parque=? AND r.servidor=0" + (sensor == null ? "" : " AND " + identidad + "=?")
                + " ORDER BY l.fecha DESC,l.id DESC LIMIT ? OFFSET ?";
        String usuario = String.valueOf(worker.id), parque = String.valueOf(worker.parkId);
        String max = String.valueOf(limite), offset = String.valueOf(desplazamiento);
        return getReadableDatabase().rawQuery(sql, sensor == null
                ? new String[]{usuario, parque, max, offset}
                : new String[]{usuario, parque, sensor, max, offset});
    }





    /** --------------------
     * Diseño lógico: worker: Worker, id: Z, limite: Z, desplazamiento: Z --> lecturasRuta() -->
     * Cursor <--
     * Descripción: Lecturas Ruta. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Cursor lecturasRuta(Worker worker, long id, int limite, int desplazamiento) {
        return getReadableDatabase().rawQuery(
                "SELECT l.ppb,l.fecha,l.lat,l.lon FROM lectura l JOIN ruta r ON r.id=l.ruta"
                + " WHERE r.usuario=? AND r.parque=? AND r.id=? ORDER BY l.id LIMIT ? OFFSET ?",
                new String[]{String.valueOf(worker.id), String.valueOf(worker.parkId), String.valueOf(id),
                        String.valueOf(limite), String.valueOf(desplazamiento)});
    }


    /** --------------------
     * Diseño lógico: worker: Worker, id: Z --> ruta() -->
     * Route <--
     * Descripción: Ruta. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Route ruta(Worker worker, long id) {
        try (Cursor c = getReadableDatabase().rawQuery(
                "SELECT r.id,inicio,fin,metros,sensor,COUNT(l.id),AVG(ppb),MIN(ppb),MAX(ppb)"
                        + " FROM ruta r LEFT JOIN lectura l ON l.ruta=r.id"
                        + " WHERE r.usuario=? AND r.parque=? AND r.id=? GROUP BY r.id",
                new String[]{String.valueOf(worker.id), String.valueOf(worker.parkId), String.valueOf(id)})) {
            return leerRuta(c);
        }
    }


    /** --------------------
     * Diseño lógico: worker: Worker --> ultimaRuta() -->
     * Route <--
     * Descripción: Ultima Ruta. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    public Route ultimaRuta(Worker worker) {
        try (Cursor c = resumen(worker.id, worker.parkId)) {
            return leerRuta(c);
        }
    }


    /** --------------------
     * Diseño lógico: c: Cursor --> leerRuta() -->
     * Route <--
     * Descripción: Leer Ruta. Persiste recorridos, posiciones, O3 y temperatura en SQLite
     * -------------------- */
    private Route leerRuta(Cursor c) {
        if (!c.moveToFirst()) return null;
        return new Route(c.getLong(0), c.getLong(1), c.isNull(2) ? null : c.getLong(2),
                c.getDouble(3), c.getString(4), c.getInt(5), c.getDouble(6), c.getInt(7), c.getInt(8));
    }
}
