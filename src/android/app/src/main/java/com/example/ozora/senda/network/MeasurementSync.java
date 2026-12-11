/*
 * Nombre: MeasurementSync.java
 * Descripción: Envía la cola local por cuenta y conserva las lecturas no confirmadas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 03/11/2026.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Envía la cola local por cuenta y conserva las lecturas no confirmadas.
 */
package com.example.ozora.senda.network;

import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import com.example.ozora.senda.auth.SessionManager;
import com.example.ozora.senda.model.MedicionAmbiental;
import com.example.ozora.senda.model.MedicionTemperatura;
import com.example.ozora.senda.routes.RouteManager;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.ExecutorService;
import org.json.JSONArray;
import org.json.JSONObject;
import java.util.concurrent.Executors;
import java.util.concurrent.atomic.AtomicBoolean;

public final class MeasurementSync {
    private static final ExecutorService RED = Executors.newSingleThreadExecutor();
    private static final AtomicBoolean EN_CURSO = new AtomicBoolean();
    private static final AtomicBoolean REPETIR_RUTAS = new AtomicBoolean();
    public static volatile String estado = "Sincronización pendiente.";
    private static volatile SessionManager owner;

    /** --------------------
     * Diseño lógico: ninguna --> MeasurementSync() --> MeasurementSync.
     * Entrada: ninguna.
     * Salida: MeasurementSync.
     * Descripción: Impide instanciar directamente esta clase de utilidades.
     * -------------------- */
    private MeasurementSync() {}

    /** --------------------
     * Diseño lógico: ninguna --> enCurso() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Consulta el indicador atómico que impide sincronizaciones simultáneas.
     * -------------------- */
    public static boolean enCurso() { return EN_CURSO.get(); }

    /** --------------------
     * Diseño lógico: SessionManager session --> estado() --> String.
     * Entrada: SessionManager session.
     * Salida: String.
     * Descripción: Devuelve el mensaje de sincronización solo a la sesión que lo originó.
     * -------------------- */
    public static String estado(SessionManager session) {
        return owner == session ? estado : "Sincronización pendiente.";
    }

    /** --------------------
     * Diseño lógico: Context context --> reintentar() --> boolean.
     * Entrada: Context context.
     * Salida: boolean.
     * Descripción: Solicita otro intento de envío de la cola y de los recorridos pendientes.
     * -------------------- */
    public static boolean reintentar(Context context) { return comenzar(context, true); }

    /** --------------------
     * Diseño lógico: Context context, boolean retry --> comenzar() --> boolean.
     * Entrada: Context context, boolean retry.
     * Salida: boolean.
     * Descripción: Programa la sincronización en el ejecutor único si no hay otra en curso.
     * -------------------- */
    private static boolean comenzar(Context context, boolean retry) {
        SessionManager session = SessionManager.current();
        if (session == null || session.token == null || !EN_CURSO.compareAndSet(false, true)) return false;
        owner = session;
        estado = "Enviando lecturas…";
        Context app = context.getApplicationContext();
        RED.execute(() -> enviarPendientes(app, session, retry));
        return true;
    }



    /** --------------------
     * Diseño lógico: Context contexto --> sincronizar() --> Ninguna (sin retorno).
     * Entrada: Context contexto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Descarga el historial de la cuenta y envía la cola local sin mezclar otra sesión.
     * -------------------- */
    public static void sincronizar(Context contexto) {
        comenzar(contexto, false);
    }

    /** --------------------
     * Diseño lógico: Context contexto --> sincronizarRecorridos() --> Ninguna (sin retorno).
     * Entrada: Context contexto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Envía las rutas finalizadas de la cuenta y conserva las no confirmadas.
     * -------------------- */
    public static void sincronizarRecorridos(Context contexto) {
        REPETIR_RUTAS.set(true);
        comenzar(contexto,false);
    }

    /** Sesión cuyos recorridos ya se descargaron del servidor. */
    private static volatile SessionManager descargada;

    /** Límite de páginas (20 lecturas cada una) por magnitud al descargar la cuenta. */
    private static final int PAGINAS_MAXIMAS = 250;

    /** --------------------
     * Diseño lógico: RouteManager rutas, LogicaFake logica, SessionManager sesion --> descargarCuenta() --> String.
     * Entrada: RouteManager rutas, LogicaFake logica, SessionManager sesion.
     * Salida: String.
     * Descripción: Importa las lecturas remotas de la sesión actual en su historial local.
     * -------------------- */
    private static String descargarCuenta(RouteManager rutas, LogicaFake logica, SessionManager sesion) {
        try {
            List<RouteManager.LecturaServidor> ozono = descargarTipo(logica, sesion, "O3");
            List<RouteManager.LecturaServidor> temperaturas = descargarTipo(logica, sesion, "TEMPERATURA");
            if (ozono == null || temperaturas == null) return null;
            int recorridos = rutas.importarDelServidor(sesion.worker, ozono, temperaturas);
            return recorridos == 0 ? "Tu cuenta no tiene recorridos de otros móviles."
                    : recorridos + " recorridos de tu cuenta descargados del servidor.";
        } catch (Exception error) {
            android.util.Log.w("SendaSync", "Descarga de la cuenta", error);
            return null;
        }
    }

    /** --------------------
     * Diseño lógico: LogicaFake logica, SessionManager sesion, String tipo --> descargarTipo() --> List<RouteManager.LecturaServidor>.
     * Entrada: LogicaFake logica, SessionManager sesion, String tipo.
     * Salida: List<RouteManager.LecturaServidor>.
     * Descripción: Pagina la descarga de un tipo de medida y conserva la identidad de la cuenta.
     * -------------------- */
    private static List<RouteManager.LecturaServidor> descargarTipo(LogicaFake logica, SessionManager sesion,
                                                                    String tipo) throws Exception {
        List<RouteManager.LecturaServidor> lecturas = new ArrayList<>();
        String cursor = null;
        for (int pagina = 0; pagina < PAGINAS_MAXIMAS; pagina++) {
            if (SessionManager.current() != sesion) return null;
            JSONObject datos = logica.historialMediciones(sesion.token, cursor, tipo);
            JSONArray items = datos.getJSONArray("mediciones");
            for (int i = 0; i < items.length(); i++) {
                JSONObject m = items.getJSONObject(i);
                lecturas.add(new RouteManager.LecturaServidor(m.getString("fecha_hora"), m.getString("nombre_micro"),
                        m.getDouble("valor"), m.getDouble("latitud"), m.getDouble("longitud")));
            }
            if (datos.isNull("siguiente")) break;
            cursor = datos.getString("siguiente");
        }
        return lecturas;
    }

    /** Recuento compartido de un envío: lecturas confirmadas y rechazadas. */
    private static final class Recuento { int sent, rejected; }



    /** --------------------
     * Diseño lógico: Context contexto, SessionManager sesion, boolean retry --> enviarPendientes() --> Ninguna (sin retorno).
     * Entrada: Context contexto, SessionManager sesion, boolean retry.
     * Salida: Ninguna (sin retorno).
     * Descripción: Recorre los lotes pendientes de ozono y temperatura del trabajador.
     * -------------------- */
    private static void enviarPendientes(Context contexto, SessionManager sesion, boolean retry) {
        try(RouteManager rutas = new RouteManager(contexto,"recorridos.db")) {
            if (SessionManager.current() != sesion) return;
            if (retry) rutas.reintentarEnvios(sesion.worker);
            SQLiteDatabase db = rutas.getWritableDatabase();
            LogicaFake logica = new LogicaFake(contexto);
            Recuento recuento = new Recuento();
            if (!enviarTabla(db, logica, sesion, false, recuento)) return;
            if (!enviarTabla(db, logica, sesion, true, recuento)) return;
            estado = recuento.sent == 0 && recuento.rejected == 0 ? "No hay lecturas pendientes de envío."
                    : recuento.sent + " enviadas · " + recuento.rejected + " rechazadas. Las lecturas se conservan en el móvil.";
            try {
                int exportadas=RouteSync.enviar(contexto,db,logica,sesion);
                if(exportadas>0) estado += "\n"+exportadas+" recorridos sincronizados con el parque.";
            } catch(Exception error) { estado += "\nNo se pudo sincronizar el recorrido: "+error.getMessage(); }
            // Con la cola vacía, trae los recorridos de la cuenta (una vez por sesión o al reintentar).
            if (retry || descargada != sesion) {
                String resultado = descargarCuenta(rutas, logica, sesion);
                if (resultado != null) { descargada = sesion; estado = estado + "\n" + resultado; }
            }
        } catch(Exception error) {
            estado="No se pudo abrir la cola local. Vuelve a entrar para reintentar.";
        } finally { EN_CURSO.set(false); if(REPETIR_RUTAS.getAndSet(false)) comenzar(contexto,false); }
    }

    /** Recorre por lotes de 50 hasta el último id existente al empezar, sin quedarse en bucle con lecturas nuevas. */

    /** --------------------
     * Diseño lógico: SQLiteDatabase db, LogicaFake logica, SessionManager sesion, boolean temperatura, Recuento recuento --> enviarTabla() --> boolean.
     * Entrada: SQLiteDatabase db, LogicaFake logica, SessionManager sesion, boolean temperatura, Recuento recuento.
     * Salida: boolean.
     * Descripción: Envía las filas de la tabla indicada y las marca enviadas solo tras confirmación del servidor.
     * -------------------- */
    private static boolean enviarTabla(SQLiteDatabase db, LogicaFake logica, SessionManager sesion,
                                       boolean temperatura, Recuento recuento) throws Exception {
        // Los nombres de tabla/columna son constantes internas, nunca datos recibidos.
        String tabla = temperatura ? "temperatura" : "lectura";
        String campos = temperatura ? "l.id,l.valor,l.fecha,l.lat,l.lon,l.nombre_micro"
                : "l.id,l.ppb,l.fecha,l.lat,l.lon,l.nombre_micro";
        String usuario = String.valueOf(sesion.worker.id), parque = String.valueOf(sesion.worker.parkId);
        long last = 0, ceiling;
        try (Cursor maximum = db.rawQuery("SELECT COALESCE(MAX(l.id),0) FROM " + tabla
                + " l JOIN ruta r ON r.id=l.ruta WHERE r.usuario=? AND r.parque=?", new String[]{usuario, parque})) {
            maximum.moveToFirst(); ceiling = maximum.getLong(0);
        }
        while (last < ceiling) {
            try(Cursor filas = db.rawQuery("SELECT " + campos + " FROM " + tabla + " l "
                    + "JOIN ruta r ON r.id=l.ruta WHERE r.usuario=? AND r.parque=? AND l.enviado=0 "
                    + "AND l.nombre_micro IS NOT NULL " + (temperatura ? "AND l.lat IS NOT NULL AND l.lon IS NOT NULL " : "")
                    + "AND l.id>? AND l.id<=? ORDER BY l.id LIMIT 50",
                    new String[]{usuario, parque, String.valueOf(last), String.valueOf(ceiling)})) {
                if (filas.getCount() == 0) break;
                while(filas.moveToNext()) {
                    if(SessionManager.current()!=sesion) return false; // No reutilizar el token de otra cuenta.
                    long id = filas.getLong(0);
                    last = id;
                    try {
                        if (temperatura) logica.guardarTemperatura(sesion.token,
                                new MedicionTemperatura(filas.getString(5),filas.getInt(1),filas.getString(2),filas.getDouble(3),filas.getDouble(4)));
                        else logica.guardarMedicion(sesion.token,
                                new MedicionAmbiental(filas.getString(5),filas.getInt(1),
                                        filas.getDouble(3),filas.getDouble(4),0,filas.getString(2),0));
                        db.execSQL("UPDATE " + tabla + " SET enviado=1,error_envio=NULL WHERE id=?",new Object[]{id});
                        recuento.sent++;
                        estado = recuento.sent + " lecturas confirmadas por el servidor…";
                    } catch(ApiClient.Error error) {
                        if(error.status==401) {
                            estado="Sesión caducada. Las mediciones siguen guardadas en el móvil.";
                            if(SessionManager.current()==sesion) SessionManager.clear();
                            return false;
                        }
                        if(error.status==403 || error.status==409 || error.status==422) {
                            db.execSQL("UPDATE " + tabla + " SET enviado=2,error_envio=? WHERE id=?",new Object[]{error.getMessage(),id});
                            recuento.rejected++;
                            estado="Lectura conservada en el móvil; servidor: "+error.getMessage();
                            continue;
                        }
                        estado="Envío pendiente. Se reintentará al recuperar la conexión.";
                        return false;
                    } catch(Exception error) {
                        estado="Envío pendiente. La lectura está guardada en el móvil.";
                        return false;
                    }
                }
            }
        }
        return true;
    }
}
