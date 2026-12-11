/*
 * Nombre: RouteMap.java
 * Descripción: Representa el trazado y conserva la interacción táctil del mapa.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Representa el trazado y conserva la interacción táctil del mapa.
 */
package com.example.ozora.senda.ui;

import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.view.ViewGroup;
import android.webkit.WebResourceRequest;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.TextView;

import com.example.ozora.senda.R;
import com.example.ozora.senda.model.RoutePoint;

import org.json.JSONArray;

import java.io.IOException;
import java.util.List;

public final class RouteMap {
    private final WebView web;
    private final TextView status;
    private boolean ready, disposed, hasPoints, offline;
    private String draw;
    private final boolean active;


    /** --------------------
     * Diseño lógico: Activity activity, WebView web, TextView status, boolean active --> RouteMap() --> RouteMap.
     * Entrada: Activity activity, WebView web, TextView status, boolean active.
     * Salida: RouteMap.
     * Descripción: Inicializa web, status, active con las dependencias y valores recibidos.
     * -------------------- */
    public RouteMap(Activity activity, WebView web, TextView status, boolean active) {
        this.web = web;
        this.status = status;
        this.active = active;
        web.setBackgroundColor(0xffd2dfc9);
        web.setOnTouchListener((view, event) -> {
            int action = event.getActionMasked();
            view.getParent().requestDisallowInterceptTouchEvent(
                    action != android.view.MotionEvent.ACTION_UP && action != android.view.MotionEvent.ACTION_CANCEL);
            return false; // El WebView conserva los gestos de arrastre y zoom del mapa.
        });
        web.getSettings().setJavaScriptEnabled(true);
        web.getSettings().setAllowFileAccess(false);
        web.getSettings().setAllowContentAccess(false);
        web.getSettings().setUserAgentString("SENDA-Equipo2/1.0 (+https://github.com/FlyxCSS/Biometria-Equipo2)");
        web.setWebViewClient(new WebViewClient() {

            /** --------------------
             * Diseño lógico: WebView view, String url --> onPageFinished() --> Ninguna (sin retorno).
             * Entrada: WebView view, String url.
             * Salida: Ninguna (sin retorno).
             * Descripción: Marca la cartografía como preparada y representa los puntos de ruta pendientes.
             * -------------------- */
            @Override public void onPageFinished(WebView view, String url) {
                if (disposed) return;
                ready = true;
                render();
            }


            /** --------------------
             * Diseño lógico: WebView view, WebResourceRequest request --> shouldOverrideUrlLoading() --> boolean.
             * Entrada: WebView view, WebResourceRequest request.
             * Salida: boolean.
             * Descripción: Devuelve true calculado a partir del estado y parámetros actuales.
             * -------------------- */
            @Override public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                if ("https".equals(request.getUrl().getScheme())
                        && "www.openstreetmap.org".equals(request.getUrl().getHost())) {
                    try { activity.startActivity(new Intent(Intent.ACTION_VIEW, request.getUrl())); }
                    catch (ActivityNotFoundException ignored) {}
                }
                return true;
            }
        });
        try {
            web.loadDataWithBaseURL("https://senda-map.invalid/",
                    HomeMapController.mapHtml(activity, "route.html"), "text/html", "utf-8", null);
        } catch (IOException error) {
            offline = true;
            showStatus();
        }
    }


    /** --------------------
     * Diseño lógico: List<RoutePoint> points, JSONArray readings, int top, int bottom --> update() --> Ninguna (sin retorno).
     * Entrada: List<RoutePoint> points, JSONArray readings, int top, int bottom.
     * Salida: Ninguna (sin retorno).
     * Descripción: Sustituye los puntos y marcadores del recorrido y refresca el mapa cuando está listo.
     * -------------------- */
    public void update(List<RoutePoint> points, JSONArray readings, int top, int bottom) {
        JSONArray segments = new JSONArray();
        JSONArray segment = null;
        long previous = 0;
        for (RoutePoint point : points) {
            if (segment == null || previous != point.segment) {
                segment = new JSONArray();
                segments.put(segment);
                previous = point.segment;
            }
            segment.put(new JSONArray().put((Object) point.latitude).put((Object) point.longitude));
        }
        hasPoints = !points.isEmpty() || readings.length() > 0;
        String next = "draw(" + segments + "," + readings + "," + active + "," + top + "," + bottom + ")";
        if (!next.equals(draw)) {
            draw = next;
            render();
        }
        showStatus();
        checkTiles();
    }


    /** --------------------
     * Diseño lógico: ninguna --> render() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Entrega a Leaflet los puntos y lecturas para dibujar el recorrido sin unir segmentos separados.
     * -------------------- */
    private void render() {
        if (ready && !disposed && draw != null) web.evaluateJavascript(draw, null);
    }


    /** --------------------
     * Diseño lógico: ninguna --> checkTiles() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el estado de las teselas para informar si falta cartografía.
     * -------------------- */
    public void checkTiles() {
        if (ready && !disposed && hasPoints) {
            web.evaluateJavascript("window.tilesUnavailable", result -> {
                if (disposed) return;
                offline = "true".equals(result);
                showStatus();
            });
        }
    }


    /** --------------------
     * Diseño lógico: ninguna --> showStatus() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza el aviso visible sobre carga o indisponibilidad de cartografía.
     * -------------------- */
    private void showStatus() {
        status.setText(offline ? R.string.route_map_offline : (active ? R.string.route_wait_gps : R.string.route_no_gps));
        status.setVisibility(offline || !hasPoints ? android.view.View.VISIBLE : android.view.View.GONE);
    }


    /** --------------------
     * Diseño lógico: ninguna --> destroy() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Detiene y destruye WebView para liberar los recursos de la cartografía.
     * -------------------- */
    public void destroy() {
        disposed = true;
        ((ViewGroup) web.getParent()).removeView(web);
        web.destroy();
    }
}
