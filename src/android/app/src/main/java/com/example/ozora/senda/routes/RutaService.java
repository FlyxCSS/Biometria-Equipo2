/*
 * Nombre: RutaService.java
 * Descripción: Mantiene captura BLE/GPS y notificación durante el recorrido.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 03/11/2026.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Mantiene captura BLE/GPS y notificación durante el recorrido.
 */
package com.example.ozora.senda.routes;

import com.example.ozora.senda.MainActivity;
import com.example.ozora.senda.R;
import android.app.*;
import android.content.*;
import android.location.Location;
import android.os.*;
import com.example.ozora.senda.integration.CapturaLlaveroController;
import com.example.ozora.senda.location.LocationTracker;
import com.example.ozora.senda.model.MedicionAmbiental;
import com.example.ozora.senda.model.MedicionTemperatura;
import com.example.ozora.senda.network.MeasurementSync;

/** Mantiene la captura si el trabajador bloquea la pantalla durante el recorrido. */
public final class RutaService extends Service implements CapturaLlaveroController.Oyente,LocationTracker.Oyente {
    public static long actual, ultimoAnuncio, desde;
    public static String estado="";
    private Location previa;
    private long segmento,vence;
    private RouteManager rutas;
    private LocationTracker gps;
    private CapturaLlaveroController captura;
    private final Handler handler=new Handler(Looper.getMainLooper());

    /** --------------------
     * Diseño lógico: Intent i --> onBind() --> IBinder.
     * Entrada: Intent i.
     * Salida: IBinder.
     * Descripción: Devuelve null calculado a partir del estado y parámetros actuales.
     * -------------------- */
    @Override public IBinder onBind(Intent i) { return null; }

    /** --------------------
     * Diseño lógico: Intent i,int flags,int startId --> onStartCommand() --> int.
     * Entrada: Intent i,int flags,int startId.
     * Salida: int.
     * Descripción: Exige sesión y acción válidas, recupera el recorrido y mantiene la captura en primer plano.
     * -------------------- */
    @Override public int onStartCommand(Intent i,int flags,int startId) {
        com.example.ozora.senda.auth.SessionManager sesion=com.example.ozora.senda.auth.SessionManager.current();
        if(sesion==null) { stopSelf(); return START_NOT_STICKY; }
        if(i==null) { stopSelf(); return START_NOT_STICKY; }
        if(actual!=0) {
            if(actual!=i.getLongExtra("ruta",0) || !i.getBooleanExtra("reanudar",false)) return START_NOT_STICKY;
            detenerSensores();
        }
        // Canal visible (icono en la barra de estado) pero silencioso; el antiguo de baja importancia se retira.
        if(Build.VERSION.SDK_INT>=26) {
            NotificationManager manager=getSystemService(NotificationManager.class);
            manager.deleteNotificationChannel("campo");
            NotificationChannel canal=new NotificationChannel("recorrido","Recorrido en curso",NotificationManager.IMPORTANCE_DEFAULT);
            canal.setDescription("Aviso fijo mientras SENDA registra un recorrido.");
            canal.setSound(null,null); canal.enableVibration(false); canal.setShowBadge(false);
            manager.createNotificationChannel(canal);
        }
        Notification.Builder n=Build.VERSION.SDK_INT>=26 ? new Notification.Builder(this,"recorrido") : new Notification.Builder(this);
        Intent home=new Intent(this,MainActivity.class).putExtra(MainActivity.EXTRA_SHOW_ROUTES, true)
                .addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP|Intent.FLAG_ACTIVITY_CLEAR_TOP);
        PendingIntent verRecorrido = PendingIntent.getActivity(this, 0, home,
                PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
        String llavero=i.getStringExtra("sensor");
        n.setSmallIcon(R.drawable.ic_s_notification).setColor(0xff1f3d2f)
            .setContentTitle("Recorrido en curso")
            .setContentText(llavero==null ? "En curso · Solo GPS" : "En curso · Llavero "+llavero)
            .setSubText("SENDA")
            .setWhen(System.currentTimeMillis()).setShowWhen(true).setUsesChronometer(true)
            .setOngoing(true).setOnlyAlertOnce(true).setCategory(Notification.CATEGORY_SERVICE)
            .setVisibility(Notification.VISIBILITY_PUBLIC)
            .setContentIntent(verRecorrido)
            .addAction(new Notification.Action.Builder(R.drawable.ic_s_notification, "Ver recorrido", verRecorrido).build());
        if(Build.VERSION.SDK_INT>=31) n.setForegroundServiceBehavior(Notification.FOREGROUND_SERVICE_IMMEDIATE);
        try { startForeground(31,n.build());
        } catch(SecurityException ex) {
            estado="Captura interrumpida. Concede ubicación precisa y reanuda desde la app.";
            stopSelf(); return START_NOT_STICKY;
        }
        if(rutas==null) rutas=new RouteManager(this);
        actual=i.getLongExtra("ruta",0); vence=Math.min(i.getLongExtra("vence",0),sesion.expiresAt);
        if(actual==0 || caducada()) { stopSelf(); return START_NOT_STICKY; }
        handler.postDelayed(this::caducada,Math.max(1,vence-System.currentTimeMillis()));
        segmento=SystemClock.elapsedRealtimeNanos(); desde=SystemClock.elapsedRealtime(); ultimoAnuncio=0;
        String sensor=i.getStringExtra("sensor");
        if(sensor!=null) {
            captura=new CapturaLlaveroController(this,this);
            if(captura.seleccionarQr(sensor) && captura.iniciar()) return START_NOT_STICKY;
        }
        if(captura!=null) { captura.detener(); captura=null; }
        gps=new LocationTracker(this,this);
        estado="Registrando GPS";
        if(!gps.iniciar()) { estado="Captura interrumpida. Revisa la ubicación y los permisos."; stopSelf(); }
        return START_NOT_STICKY;
    }

    /** --------------------
     * Diseño lógico: Context context, RouteManager routes, long id --> finalizar() --> Ninguna (sin retorno).
     * Entrada: Context context, RouteManager routes, long id.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cierra el recorrido, solicita su sincronización y detiene el servicio si corresponde al activo.
     * -------------------- */
    public static void finalizar(Context context, RouteManager routes, long id) {
        routes.finalizar(id);
        MeasurementSync.sincronizarRecorridos(context);
        if (actual == id) {
            actual = 0;
            context.stopService(new Intent(context, RutaService.class));
        }
    }


    /** --------------------
     * Diseño lógico: ninguna --> caducada() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Comprueba la caducidad de sesión y finaliza el recorrido antes de detener la captura vencida.
     * -------------------- */
    private boolean caducada() {
        if(actual==0) return true;
        if(System.currentTimeMillis()<vence) return false;
        rutas.finalizar(actual); actual=0; estado="La sesión ha caducado."; stopSelf(); return true;
    }

    /** --------------------
     * Diseño lógico: String s --> alCambiarEstado() --> Ninguna (sin retorno).
     * Entrada: String s.
     * Salida: Ninguna (sin retorno).
     * Descripción: Publica el nuevo estado de captura y el diagnóstico de permisos o recepción.
     * -------------------- */
    @Override public void alCambiarEstado(String s) { if(actual!=0) estado=s; }

    /** --------------------
     * Diseño lógico: String s --> alOcurrirError() --> Ninguna (sin retorno).
     * Entrada: String s.
     * Salida: Ninguna (sin retorno).
     * Descripción: Notifica el error de captura al consumidor para mostrar o registrar su causa.
     * -------------------- */
    @Override public void alOcurrirError(String s) { alCambiarEstado(s); }

    /** --------------------
     * Diseño lógico: String s --> alDescartarMedicion() --> Ninguna (sin retorno).
     * Entrada: String s.
     * Salida: Ninguna (sin retorno).
     * Descripción: Informa del motivo por el que una lectura no supera la validación de captura.
     * -------------------- */
    @Override public void alDescartarMedicion(String s) { alCambiarEstado(s); }

    /** --------------------
     * Diseño lógico: ninguna --> alRecibirAnuncio() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Filtra el anuncio por identidad del llavero y lo dirige al preparador del tipo de medida.
     * -------------------- */
    @Override public void alRecibirAnuncio() { if(actual!=0) ultimoAnuncio=SystemClock.elapsedRealtime(); }

    /** --------------------
     * Diseño lógico: Location p --> alRecibirUbicacion() --> Ninguna (sin retorno).
     * Entrada: Location p.
     * Salida: Ninguna (sin retorno).
     * Descripción: Entrega o procesa una posición GPS recibida sin crear coordenadas ficticias.
     * -------------------- */
    @Override public void alRecibirUbicacion(Location p) {
        if(caducada() || !RouteManager.util(p)) return;
        if(previa!=null && p.getElapsedRealtimeNanos()<=previa.getElapsedRealtimeNanos()) return;
        boolean deGps=android.location.LocationManager.GPS_PROVIDER.equals(p.getProvider());
        if(deGps) ultimoGps=p.getElapsedRealtimeNanos();
        // 1. La red móvil es mucho menos precisa: solo se usa si el GPS lleva más de 15 s sin dar posición.
        if(!deGps && ultimoGps>0 && p.getElapsedRealtimeNanos()-ultimoGps<15_000_000_000L) return;
        // 2. El trazado solo admite posiciones con error de hasta 25 m.
        if(p.getAccuracy()>PRECISION_TRAZADO_M) return;
        float distancia=previa==null ? 0 : previa.distanceTo(p);
        if(previa!=null) {
            // 3. Parado, el GPS "baila" unos metros: no sumar movimientos menores que su propio error.
            float minimo=Math.max(3f, Math.max(p.getAccuracy(), previa.getAccuracy())*0.6f);
            if(distancia<minimo) return;
            // 4. Saltos imposibles a pie (más de 10 m/s ≈ 36 km/h) son errores del receptor.
            double segundos=(p.getElapsedRealtimeNanos()-previa.getElapsedRealtimeNanos())/1e9;
            if(segundos>0 && segundos<60 && distancia/segundos>VELOCIDAD_MAXIMA_MS) return;
        }
        rutas.punto(actual,p,segmento,distancia); previa=new Location(p);
    }

    /** Error máximo (m) de una posición para dibujar el recorrido y sumar distancia. */
    private static final float PRECISION_TRAZADO_M = 25f;
    /** Velocidad máxima creíble de un guardabosques a pie o en carrera corta. */
    private static final double VELOCIDAD_MAXIMA_MS = 10.0;
    private long ultimoGps;

    /** --------------------
     * Diseño lógico: MedicionAmbiental m,int rssi --> alPrepararMedicion() --> Ninguna (sin retorno).
     * Entrada: MedicionAmbiental m,int rssi.
     * Salida: Ninguna (sin retorno).
     * Descripción: Recibe una lectura de ozono validada para guardarla en la ruta y actualizar su estado.
     * -------------------- */
    @Override public void alPrepararMedicion(MedicionAmbiental m,int rssi) {
        if(!caducada()) {
            rutas.lectura(actual,m);
            estado="GPS y lectura guardados en el móvil";
            MeasurementSync.sincronizar(this);
        }
    }

    /** --------------------
     * Diseño lógico: MedicionTemperatura medicion --> alPrepararTemperatura() --> Ninguna (sin retorno).
     * Entrada: MedicionTemperatura medicion.
     * Salida: Ninguna (sin retorno).
     * Descripción: Recibe una temperatura validada para guardarla de forma independiente al ozono.
     * -------------------- */
    @Override public void alPrepararTemperatura(MedicionTemperatura medicion) {
        if (!caducada()) {
            rutas.temperatura(actual, medicion);
            MeasurementSync.sincronizar(this);
        }
    }

    /** --------------------
     * Diseño lógico: ninguna --> detenerSensores() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cancela callbacks y escuchas BLE/GPS y descarta la posición transitoria.
     * -------------------- */
    private void detenerSensores() {
        handler.removeCallbacksAndMessages(null);
        if(captura!=null) captura.detener();
        if(gps!=null) gps.detener();
        captura=null; gps=null; previa=null; ultimoGps=0;
    }

    /** --------------------
     * Diseño lógico: ninguna --> onDestroy() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Libera los recursos y callbacks de la pantalla antes de destruirla.
     * -------------------- */
    @Override public void onDestroy() {
        detenerSensores();
        if(rutas!=null) rutas.close();
        actual=0; ultimoAnuncio=0; super.onDestroy();
    }
}
