/*
 * Nombre: PermissionsActivity.java
 * Descripción: Muestra y solicita los permisos de ubicación, BLE y notificaciones y el estado del GPS.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de PermissionsActivity con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.ui;

import android.Manifest;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.location.LocationManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.provider.Settings;
import android.view.View;
import android.widget.TextView;
import androidx.core.app.NotificationManagerCompat;
import com.example.ozora.senda.R;
import com.example.ozora.senda.auth.SessionManager;

/** Información de permisos reales. Android conserva el control de su autorización. */
public final class PermissionsActivity extends FieldScreen {
    private boolean notifications;
    private SessionManager session;

    /** --------------------
     * Diseño lógico: Bundle state --> onCreate() --> Ninguna (sin retorno).
     * Entrada: Bundle state.
     * Salida: Ninguna (sin retorno).
     * Descripción: Inicializa la pantalla o componente, recupera su estado y conecta sus controles y dependencias.
     * -------------------- */
    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        session = SessionManager.current();
        if (session == null) { finish(); return; }
        notifications = getIntent().getBooleanExtra("notifications", false);
        setContentView(R.layout.activity_permissions);
        protegerBarras(findViewById(R.id.permissions_root));
        findViewById(R.id.permissions_back).setOnClickListener(v -> finish());
        text(R.id.permissions_title, notifications ? "Notificaciones" : "Ubicación");
        text(R.id.permissions_subtitle, notifications ? "Los avisos de tu recorrido" : "Cada lectura, en su lugar");
        text(R.id.permissions_explanation, notifications
                ? "SENDA muestra el estado del recorrido y los avisos de captura. Puedes revisar los canales de notificación en Android."
                : "La ubicación precisa permite dibujar tu recorrido y asociar las mediciones a su posición. Se utiliza mientras registras un recorrido, también con la pantalla apagada.");
        findViewById(R.id.permissions_enable).setOnClickListener(v -> enable());
        findViewById(R.id.permissions_system).setOnClickListener(v -> system());
    }

    /** --------------------
     * Diseño lógico: ninguna --> onResume() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza la vista al volver de los ajustes o permisos de Android.
     * -------------------- */
    @Override protected void onResume() {
        super.onResume();
        if (session == null || SessionManager.current() != session) { finish(); return; }
        refresh();
    }

    /** --------------------
     * Diseño lógico: String permission --> granted() --> boolean.
     * Entrada: String permission.
     * Salida: boolean.
     * Descripción: Devuelve checkSelfPermission(permission) == PackageManager.PERMISSION_GRANTED calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private boolean granted(String permission) { return checkSelfPermission(permission) == PackageManager.PERMISSION_GRANTED; }

    /** --------------------
     * Diseño lógico: ninguna --> gps() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Devuelve manager != null && (manager.isProviderEnabled(LocationManager.GPS_PROVIDER) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private boolean gps() {
        LocationManager manager = (LocationManager)getSystemService(LOCATION_SERVICE);
        return manager != null && (manager.isProviderEnabled(LocationManager.GPS_PROVIDER)
                || manager.isProviderEnabled(LocationManager.NETWORK_PROVIDER));
    }

    /** --------------------
     * Diseño lógico: int id, String value --> text() --> Ninguna (sin retorno).
     * Entrada: int id, String value.
     * Salida: Ninguna (sin retorno).
     * Descripción: Crea u obtiene el control de texto utilizado por la pantalla con el identificador o estilo solicitado.
     * -------------------- */
    private void text(int id, String value) { ((TextView)findViewById(id)).setText(value); }

    /** --------------------
     * Diseño lógico: ninguna --> refresh() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Consulta permisos y GPS y actualiza mensajes, indicadores y botones de configuración.
     * -------------------- */
    private void refresh() {
        boolean ready = notifications ? NotificationManagerCompat.from(this).areNotificationsEnabled()
                : granted(Manifest.permission.ACCESS_FINE_LOCATION) && gps();
        text(R.id.permissions_status, ready ? "Activadas" : notifications ? "Desactivadas"
                : granted(Manifest.permission.ACCESS_FINE_LOCATION) ? "Ubicación del móvil apagada"
                : granted(Manifest.permission.ACCESS_COARSE_LOCATION) ? "Solo ubicación aproximada" : "Permiso pendiente");
        ((TextView)findViewById(R.id.permissions_status)).setTextColor(getColor(ready ? R.color.status_success : R.color.status_neutral));
        text(R.id.permissions_description, notifications
                ? ready ? "Android permite las notificaciones de SENDA. Revisa los canales si no recibes algún aviso."
                        : "Los avisos están desactivados. Puedes permitirlos para consultar el estado del recorrido."
                : ready ? "La ubicación precisa está permitida y el servicio de ubicación está encendido."
                        : "Para registrar el recorrido, permite la ubicación precisa y activa la ubicación del móvil.");
        text(R.id.permissions_enable, notifications ? "Permitir notificaciones"
                : granted(Manifest.permission.ACCESS_FINE_LOCATION) ? "Activar ubicación del móvil" : "Permitir ubicación precisa");
        findViewById(R.id.permissions_enable).setVisibility(ready ? View.GONE : View.VISIBLE);
    }

    /** --------------------
     * Diseño lógico: ninguna --> enable() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Solicita el permiso de notificaciones o ubicación que requiere el modo actual.
     * -------------------- */
    private void enable() {
        if (notifications) {
            if (Build.VERSION.SDK_INT >= 33 && !granted(Manifest.permission.POST_NOTIFICATIONS))
                requestPermissions(new String[]{Manifest.permission.POST_NOTIFICATIONS}, 1);
            else system();
        } else if (!granted(Manifest.permission.ACCESS_FINE_LOCATION)) {
            requestPermissions(new String[]{Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION}, 2);
        } else open(new Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS));
    }

    /** --------------------
     * Diseño lógico: ninguna --> system() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Construye la navegación a ajustes de notificaciones de SENDA o a su ficha de aplicación.
     * -------------------- */
    private void system() {
        open(notifications && Build.VERSION.SDK_INT >= 26
                ? new Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, getPackageName())
                : new Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.fromParts("package", getPackageName(), null)));
    }

    /** --------------------
     * Diseño lógico: Intent intent --> open() --> Ninguna (sin retorno).
     * Entrada: Intent intent.
     * Salida: Ninguna (sin retorno).
     * Descripción: Abre el Intent de ajustes y muestra una alternativa legible si Android no lo admite.
     * -------------------- */
    private void open(Intent intent) {
        try { startActivity(intent); }
        catch (android.content.ActivityNotFoundException e) { text(R.id.permissions_feedback, "Abre Ajustes de Android → Aplicaciones → SENDA para revisar el permiso."); }
    }

    /** --------------------
     * Diseño lógico: int code, String[] permissions, int[] results --> onRequestPermissionsResult() --> Ninguna (sin retorno).
     * Entrada: int code, String[] permissions, int[] results.
     * Salida: Ninguna (sin retorno).
     * Descripción: Revisa el resultado de permisos y continúa únicamente con los recursos autorizados.
     * -------------------- */
    @Override public void onRequestPermissionsResult(int code, String[] permissions, int[] results) {
        super.onRequestPermissionsResult(code, permissions, results);
        if (SessionManager.current() != session) { finish(); return; }
        refresh();
        boolean allowed = notifications ? NotificationManagerCompat.from(this).areNotificationsEnabled()
                : granted(Manifest.permission.ACCESS_FINE_LOCATION);
        text(R.id.permissions_feedback, allowed ? "Permiso actualizado."
                : "El permiso sigue desactivado. Si Android ya no lo pregunta, puedes cambiarlo en sus ajustes.");
    }
}
