/*
 * Nombre: HomeMapController.java
 * Descripción: Coordina Leaflet en WebView, filtros de lecturas, ubicación y estados de cartografía de Inicio.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de HomeMapController con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.ui;

import android.Manifest;
import android.app.Activity;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.database.Cursor;
import android.location.Location;
import android.net.Uri;
import android.os.SystemClock;
import android.view.View;
import android.webkit.*;
import android.widget.TextView;
import com.example.ozora.senda.R;
import com.example.ozora.senda.auth.SessionManager;
import com.example.ozora.senda.location.LocationTracker;
import com.example.ozora.senda.routes.RouteManager;
import com.google.android.material.button.MaterialButton;
import com.google.android.material.button.MaterialButtonToggleGroup;
import org.json.JSONArray;
import java.io.*;
import java.nio.charset.StandardCharsets;
import java.text.SimpleDateFormat;
import java.util.*;
import java.util.concurrent.*;

/** Mapa visible de Inicio. Usa el GPS compartido y lecturas reales de la cuenta actual. */
public final class HomeMapController implements LocationTracker.Oyente {
    private final Activity activity;
    private final View root;
    private final WebView web;
    private final LocationTracker location;
    private final SessionManager session;
    private final ExecutorService reader = Executors.newSingleThreadExecutor();
    private boolean ready, disposed, enabled, week, foreground, mapUnavailable;
    private Location last;
    private JSONArray points = new JSONArray();
    private int min, max;
    private long lastRefresh;
    /** Capa elegida en el desplegable: ozono o temperatura. */
    private boolean temperature;


    /** --------------------
     * Diseño lógico: Activity activity, View root, SessionManager session, boolean enabled, boolean week --> HomeMapController() --> HomeMapController.
     * Entrada: Activity activity, View root, SessionManager session, boolean enabled, boolean week.
     * Salida: HomeMapController.
     * Descripción: Construye la instancia con las dependencias recibidas y prepara su estado inicial.
     * -------------------- */
    public HomeMapController(Activity activity, View root, SessionManager session, boolean enabled, boolean week) {
        this(activity, root, session, enabled, week, false);
    }

    /** --------------------
     * Diseño lógico: Activity activity, View root, SessionManager session, boolean enabled, boolean week, boolean backdrop --> HomeMapController() --> HomeMapController.
     * Entrada: Activity activity, View root, SessionManager session, boolean enabled, boolean week, boolean backdrop.
     * Salida: HomeMapController.
     * Descripción: Inicializa activity, root, session, enabled, week con las dependencias y valores recibidos.
     * -------------------- */
    public HomeMapController(Activity activity, View root, SessionManager session, boolean enabled, boolean week, boolean backdrop) {
        this.activity = activity;
        this.root = root;
        this.session = session;
        this.enabled = enabled;
        this.week = week;
        web = root.findViewById(R.id.home_map);
        location = new LocationTracker(activity, this);
        web.getSettings().setJavaScriptEnabled(true);
        web.getSettings().setAllowFileAccess(false);
        web.getSettings().setAllowContentAccess(false);
        web.getSettings().setGeolocationEnabled(false);
        web.getSettings().setUserAgentString("SENDA-Equipo2/1.0 (+https://github.com/FlyxCSS/Biometria-Equipo2)");
        web.setWebViewClient(new WebViewClient() {

            /** --------------------
             * Diseño lógico: WebView view, String url --> onPageFinished() --> Ninguna (sin retorno).
             * Entrada: WebView view, String url.
             * Salida: Ninguna (sin retorno).
             * Descripción: Configura la cartografía cargada y aplica los puntos, posición y modo de fondo pendientes.
             * -------------------- */
            @Override public void onPageFinished(WebView view, String url) {
                if (disposed) return;
                if (backdrop) web.evaluateJavascript("document.querySelector('.leaflet-tile-pane').style.filter='blur(5px) saturate(.75)';map.dragging.disable();map.touchZoom.disable();map.doubleClickZoom.disable();map.scrollWheelZoom.disable();", null);
                ready = true;
                render();
                if (last != null) position(true);
                root.post(() -> updateMapInset());
            }

            /** --------------------
             * Diseño lógico: WebView view, WebResourceRequest request, WebResourceError error --> onReceivedError() --> Ninguna (sin retorno).
             * Entrada: WebView view, WebResourceRequest request, WebResourceError error.
             * Salida: Ninguna (sin retorno).
             * Descripción: Marca como no disponible la cartografía principal o sus teselas y muestra el estado de conexión.
             * -------------------- */
            @Override public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame() || "tile.openstreetmap.org".equals(request.getUrl().getHost())) {
                    mapUnavailable = true;
                    android.util.Log.w("SendaMap", "Error de cartografía: " + error.getErrorCode() + " " + error.getDescription());
                    if (foreground) status(activity.getString(R.string.home_map_offline));
                }
            }

            /** --------------------
             * Diseño lógico: WebView view, WebResourceRequest request --> shouldOverrideUrlLoading() --> boolean.
             * Entrada: WebView view, WebResourceRequest request.
             * Salida: boolean.
             * Descripción: Abre externamente la atribución HTTPS de OpenStreetMap y bloquea otras navegaciones dentro del mapa.
             * -------------------- */
            @Override public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri url = request.getUrl();
                if ("https".equals(url.getScheme()) && "www.openstreetmap.org".equals(url.getHost())) {
                    try { activity.startActivity(new Intent(Intent.ACTION_VIEW, url)); }
                    catch (android.content.ActivityNotFoundException ignored) {}
                }
                return true;
            }
        });
        try {
            String html = mapHtml(activity, "home.html");
            web.loadDataWithBaseURL("https://senda-map.invalid/", html, "text/html", "utf-8", null);
        } catch (IOException error) { status(activity.getString(R.string.home_map_offline)); }
        root.findViewById(R.id.home_heat_toggle).setOnClickListener(v -> {
            this.enabled = !this.enabled;
            updateControls();
            refresh(true);
        });
        MaterialButtonToggleGroup periods = root.findViewById(R.id.home_period);
        periods.check(week ? R.id.home_week : R.id.home_today);
        periods.addOnButtonCheckedListener((group, id, checked) -> {
            if (checked) { this.week = id == R.id.home_week; updateControls(); refresh(true); }
        });
        TextView layer = root.findViewById(R.id.home_layer_name);
        layer.setOnClickListener(v -> {
            android.widget.PopupMenu menu = new android.widget.PopupMenu(activity, v);
            menu.getMenu().add(0, 1, 0, activity.getString(R.string.home_ozone));
            menu.getMenu().add(0, 2, 1, "Temperatura");
            menu.setOnMenuItemClickListener(item -> {
                temperature = item.getItemId() == 2;
                layer.setText(item.getTitle());
                updateControls();
                refresh(true);
                return true;
            });
            menu.show();
        });
        if (!backdrop) {
            View panel = root.findViewById(R.id.home_bottom_card);
            panel.addOnLayoutChangeListener((v, l, t, r, b, ol, ot, or, ob) -> { if (t != ot || b != ob) updateMapInset(); });
        } else root.findViewById(R.id.home_recenter).setVisibility(View.GONE);
        updateControls();
        refresh(true);
    }

    /** --------------------
     * Diseño lógico: ninguna --> updateMapInset() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Calcula el espacio oculto por la tarjeta inferior y ajusta el área útil de Leaflet.
     * -------------------- */
    private void updateMapInset() {
        if (!ready || disposed) return;
        View panel = root.findViewById(R.id.home_bottom_card);
        float height = panel.getVisibility() == View.VISIBLE
                ? Math.max(0, root.getHeight() - panel.getTop()) : 0;
        web.evaluateJavascript("setBottom(" + (height / activity.getResources().getDisplayMetrics().density + 8) + ")", null);
    }


    /** --------------------
     * Diseño lógico: Activity activity, String file --> mapHtml() --> String.
     * Entrada: Activity activity, String file.
     * Salida: String.
     * Descripción: Inserta los recursos locales de Leaflet en el HTML del mapa solicitado.
     * -------------------- */
    static String mapHtml(Activity activity, String file) throws IOException {
        return asset(activity, file).replace("/*LEAFLET_CSS*/", asset(activity, "leaflet.css"))
                .replace("/*LEAFLET_JS*/", asset(activity, "leaflet.js"));
    }


    /** --------------------
     * Diseño lógico: Activity activity, String file --> asset() --> String.
     * Entrada: Activity activity, String file.
     * Salida: String.
     * Descripción: Lee un recurso de map/ como texto UTF-8 y cierra su flujo.
     * -------------------- */
    private static String asset(Activity activity, String file) throws IOException {
        try (InputStream stream = activity.getAssets().open("map/" + file);
             ByteArrayOutputStream output = new ByteArrayOutputStream()) {
            byte[] buffer = new byte[8192];
            int count;
            while ((count = stream.read(buffer)) != -1) output.write(buffer, 0, count);
            return output.toString(StandardCharsets.UTF_8.name());
        }
    }


    /** --------------------
     * Diseño lógico: ninguna --> heatEnabled() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Consulta si está activada la capa de concentraciones.
     * -------------------- */
    public boolean heatEnabled() { return enabled; }

    /** --------------------
     * Diseño lógico: ninguna --> weekSelected() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Consulta si el filtro actual corresponde a la última semana.
     * -------------------- */
    public boolean weekSelected() { return week; }


    /** --------------------
     * Diseño lógico: ninguna --> start() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Reanuda WebView y ubicación, comprueba el permiso preciso y refresca las lecturas.
     * -------------------- */
    public void start() {
        foreground = true;
        web.onResume();
        if (activity.checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            status(activity.getString(R.string.home_location_permission));
            return;
        }
        status(activity.getString(R.string.home_wait_location));
        location.iniciar();
        refresh(true);
    }


    /** --------------------
     * Diseño lógico: ninguna --> stop() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Detiene ubicación y WebView y retira la posición transitoria del mapa.
     * -------------------- */
    public void stop() {
        foreground = false;
        location.detener();
        last = null;
        if (ready) web.evaluateJavascript("clearPosition()", null);
        web.onPause();
    }


    /** --------------------
     * Diseño lógico: ninguna --> destroy() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cancela el lector en segundo plano y destruye WebView para liberar sus recursos.
     * -------------------- */
    public void destroy() {
        disposed = true;
        stop();
        reader.shutdownNow();
        web.stopLoading();
        web.destroy();
    }


    /** --------------------
     * Diseño lógico: ninguna --> recenter() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Reintenta teselas si fallaron y centra el mapa en una ubicación todavía vigente.
     * -------------------- */
    public void recenter() {
        if (ready && mapUnavailable) web.evaluateJavascript("retryTiles()", null);
        if (last == null) { start(); return; }
        long age = SystemClock.elapsedRealtimeNanos() - last.getElapsedRealtimeNanos();
        if (age < 0 || age > 30_000_000_000L) { last = null; start(); return; }
        position(true);
    }


    /** --------------------
     * Diseño lógico: Location position --> alRecibirUbicacion() --> Ninguna (sin retorno).
     * Entrada: Location position.
     * Salida: Ninguna (sin retorno).
     * Descripción: Acepta posiciones recientes de la sesión activa y actualiza el marcador sin reutilizar GPS caducado.
     * -------------------- */
    @Override public void alRecibirUbicacion(Location position) {
        if (!foreground || disposed || SessionManager.current() != session) return;
        long age = SystemClock.elapsedRealtimeNanos() - position.getElapsedRealtimeNanos();
        if (age < 0 || age > 30_000_000_000L || !position.hasAccuracy()
                || !Float.isFinite(position.getAccuracy()) || position.getAccuracy() < 0
                || position.getAccuracy() > 100 || !Double.isFinite(position.getLatitude())
                || !Double.isFinite(position.getLongitude()) || Math.abs(position.getLatitude()) > 90
                || Math.abs(position.getLongitude()) > 180) return;
        boolean first = last == null;
        last = new Location(position);
        if (ready) position(first);
        showStatus();
    }


    /** --------------------
     * Diseño lógico: String error --> alOcurrirError() --> Ninguna (sin retorno).
     * Entrada: String error.
     * Salida: Ninguna (sin retorno).
     * Descripción: Muestra el error de ubicación solo mientras la pantalla sigue activa.
     * -------------------- */
    @Override public void alOcurrirError(String error) { if (!disposed && foreground) status(error); }


    /** --------------------
     * Diseño lógico: boolean recenter --> position() --> Ninguna (sin retorno).
     * Entrada: boolean recenter.
     * Salida: Ninguna (sin retorno).
     * Descripción: Envía a Leaflet las coordenadas y precisión de la última posición aceptada.
     * -------------------- */
    private void position(boolean recenter) {
        if (!ready || last == null) return;
        web.evaluateJavascript("setPosition(" + last.getLatitude() + "," + last.getLongitude() + ","
                + last.getAccuracy() + "," + recenter + ")", null);
    }


    /** --------------------
     * Diseño lógico: ninguna --> updateControls() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Sincroniza la visibilidad de leyenda y filtros con el estado de la capa de calor.
     * -------------------- */
    private void updateControls() {
        root.findViewById(R.id.home_legend).setVisibility(enabled ? View.VISIBLE : View.GONE);
        root.findViewById(R.id.home_heat_filters).setVisibility(enabled ? View.VISIBLE : View.GONE);
        View reading = root.findViewById(R.id.home_reading);
        if (reading != null) reading.setVisibility(enabled ? View.GONE : View.VISIBLE);
        TextView legendTitle = root.findViewById(R.id.home_legend_title);
        if (legendTitle != null) legendTitle.setText((temperature ? "CAPA DE TEMPERATURA" : "CAPA DE OZONO")
                + (week ? " · 7 DÍAS" : " · HOY"));
        TextView unit = root.findViewById(R.id.home_legend_unit);
        if (unit != null) unit.setText(temperature ? "°C" : "ppb");
        MaterialButton button = root.findViewById(R.id.home_heat_toggle);
        button.setChecked(enabled);
        int ink = activity.getColor(R.color.senda_ink);
        button.setBackgroundTintList(android.content.res.ColorStateList.valueOf(enabled ? ink : 0x00ffffff));
        button.setIconTint(android.content.res.ColorStateList.valueOf(enabled ? 0xffffffff : ink));
        button.setContentDescription(activity.getString(enabled ? R.string.home_heat_hide : R.string.home_heat_show));
        render();
        showStatus();
    }


    /** --------------------
     * Diseño lógico: boolean force --> refresh() --> Ninguna (sin retorno).
     * Entrada: boolean force.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba las teselas y consulta lecturas de la cuenta sin aplicar respuestas de otra sesión.
     * -------------------- */
    public void refresh(boolean force) {
        if (ready && foreground && !disposed) {
            web.evaluateJavascript("window.tileState || null", value -> {
                if (disposed || !foreground || "null".equals(value)) return;
                try {
                    org.json.JSONObject state = new org.json.JSONObject(value);
                    mapUnavailable = state.getInt("loaded") == 0 && state.getInt("failed") > 0;
                    showStatus();
                } catch (org.json.JSONException ignored) {}
            });
        }
        long now = SystemClock.elapsedRealtime();
        if (disposed || (!force && now - lastRefresh < 15000)) return;
        lastRefresh = now;
        boolean requestedWeek = week;
        if (temperature) {
            // El llavero actual no mide temperatura: la capa se muestra vacía, sin datos inventados.
            points = new JSONArray(); min = 0; max = 0;
            ((TextView) root.findViewById(R.id.home_min)).setText("—");
            ((TextView) root.findViewById(R.id.home_mid)).setText("");
            ((TextView) root.findViewById(R.id.home_max)).setText("—");
            render(); showStatus();
            return;
        }
        Calendar start = Calendar.getInstance();
        start.set(Calendar.HOUR_OF_DAY, 0); start.set(Calendar.MINUTE, 0);
        start.set(Calendar.SECOND, 0); start.set(Calendar.MILLISECOND, 0);
        if (requestedWeek) start.add(Calendar.DAY_OF_MONTH, -6);
        SimpleDateFormat utc = new SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSS'Z'", Locale.ROOT);
        utc.setTimeZone(TimeZone.getTimeZone("UTC"));
        String since = utc.format(start.getTime()), until = utc.format(new Date());
        reader.execute(() -> {
            JSONArray result = new JSONArray();
            int minimum = Integer.MAX_VALUE, maximum = Integer.MIN_VALUE;
            try (RouteManager routes = new RouteManager(activity.getApplicationContext());
                 Cursor cursor = routes.puntosCalor(session.worker, since, until)) {
                while (cursor.moveToNext()) {
                    int value = (int) Math.round(cursor.getDouble(2));
                    result.put(new JSONArray().put(cursor.getDouble(0)).put(cursor.getDouble(1)).put(value));
                    minimum = Math.min(minimum, value); maximum = Math.max(maximum, value);
                }
            } catch (Exception error) {
                activity.runOnUiThread(() -> {
                    if (!disposed) status("No se pudieron cargar las mediciones del mapa.");
                });
                return;
            }
            int low = minimum == Integer.MAX_VALUE ? 0 : minimum;
            int high = maximum == Integer.MIN_VALUE ? 0 : maximum;
            activity.runOnUiThread(() -> {
                if (disposed || requestedWeek != week || temperature || SessionManager.current() != session) return;
                points = result; min = low; max = high;
                // Escala fija de la UE (ver colorOzono en assets/map/home.html), igual para todas las cuentas.
                ((TextView) root.findViewById(R.id.home_min)).setText("0 · buena");
                TextView mid = root.findViewById(R.id.home_mid);
                if (mid != null) mid.setText("60 · objetivo UE");
                ((TextView) root.findViewById(R.id.home_max)).setText("120+ · alerta");
                render(); showStatus();
            });
        });
    }


    /** --------------------
     * Diseño lógico: ninguna --> render() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Entrega a Leaflet los puntos y límites ambientales del filtro actual.
     * -------------------- */
    private void render() {
        if (!ready || disposed) return;
        web.evaluateJavascript("setReadings(" + points + "," + enabled + "," + min + "," + max + ")", null);
    }


    /** --------------------
     * Diseño lógico: ninguna --> showStatus() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Prioriza avisos de cartografía, ubicación y ausencia de lecturas.
     * -------------------- */
    private void showStatus() {
        if (mapUnavailable) { status(activity.getString(R.string.home_map_offline)); return; }
        if (last == null) return;
        String message = !enabled ? "" : temperature ? "Sin mediciones de temperatura: el llavero actual solo mide ozono."
                : activity.getString(points.length() == 0 ? R.string.home_no_heat : R.string.home_heat_note);
        if (enabled && points.length() >= 1500) message += " · Últimas 1500 ubicaciones";
        status(message);
    }


    /** --------------------
     * Diseño lógico: String message --> status() --> Ninguna (sin retorno).
     * Entrada: String message.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza el texto y la visibilidad del aviso del mapa.
     * -------------------- */
    private void status(String message) {
        TextView status = root.findViewById(R.id.home_map_status);
        status.setText(message);
        status.setVisibility(message.isEmpty() ? View.GONE : View.VISIBLE);
    }
}
