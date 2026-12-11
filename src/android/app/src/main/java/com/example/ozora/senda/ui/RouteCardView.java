/*
 * Nombre: RouteCardView.java
 * Descripción: Construye y actualiza la tarjeta de un recorrido, su estado y su vista previa.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de RouteCardView con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.ui;

import android.content.Context;
import android.view.View;
import android.widget.TextView;
import com.example.ozora.senda.R;
import com.example.ozora.senda.model.Route;
import com.example.ozora.senda.model.RoutePoint;
import com.example.ozora.senda.routes.RoutePeriod;
import com.google.android.material.card.MaterialCardView;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.List;
import java.util.Locale;
import java.util.TimeZone;

public final class RouteCardView extends MaterialCardView {
    private long routeId,start;
    private int numero;

    /** --------------------
     * Diseño lógico: Context context --> RouteCardView() --> RouteCardView.
     * Entrada: Context context.
     * Salida: RouteCardView.
     * Descripción: Construye la instancia con las dependencias recibidas y prepara su estado inicial.
     * -------------------- */
    public RouteCardView(Context context) {
        super(context);
        float density=getResources().getDisplayMetrics().density;
        setRadius(26*density); setCardElevation(density);
        setStrokeColor(0x00ffffff); setCardBackgroundColor(0xffffffff);
        setClickable(true); setFocusable(true);
        View.inflate(context,R.layout.item_route,this);
    }


    private CalidadAire calidad;
    private boolean active;

    /** --------------------
     * Diseño lógico: CalidadAire calidad --> setCalidad() --> Ninguna (sin retorno).
     * Entrada: CalidadAire calidad.
     * Salida: Ninguna (sin retorno).
     * Descripción: Calidad media de la ruta: se muestra como chip en los recorridos terminados.
     * -------------------- */
    public void setCalidad(CalidadAire calidad) { this.calidad=calidad; pintarEstado(); }

    /** --------------------
     * Diseño lógico: ninguna --> pintarEstado() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza la etiqueta y colores de ruta activa o finalizada.
     * -------------------- */
    private void pintarEstado() {
        android.widget.TextView chip=findViewById(R.id.route_status);
        if(active) {
            chip.setText(R.string.routes_in_progress);
            chip.setTextColor(0xff1f3d2f);
            chip.setBackgroundTintList(android.content.res.ColorStateList.valueOf(0xffe4ede2));
            chip.setCompoundDrawableTintList(android.content.res.ColorStateList.valueOf(0xff3e9b5a));
            chip.setVisibility(VISIBLE);
        } else if(calidad!=null) {
            chip.setText(calidad.etiqueta);
            chip.setTextColor(calidad.texto);
            chip.setBackgroundTintList(android.content.res.ColorStateList.valueOf(calidad.fondo));
            chip.setCompoundDrawableTintList(android.content.res.ColorStateList.valueOf(calidad.punto));
            chip.setVisibility(VISIBLE);
        } else chip.setVisibility(GONE);
    }

    /** --------------------
     * Diseño lógico: long id,int numero,long start,Long end,double meters,int count,List<RoutePoint> points --> bind() --> Ninguna (sin retorno).
     * Entrada: long id,int numero,long start,Long end,double meters,int count,List<RoutePoint> points.
     * Salida: Ninguna (sin retorno).
     * Descripción: Asocia identificador, número visible e inicio a la tarjeta y prepara su vista previa.
     * -------------------- */
    public void bind(long id,int numero,long start,Long end,double meters,int count,List<RoutePoint> points) {
        this.routeId=id; this.numero=numero; this.start=start;
        ((RoutePreviewView)findViewById(R.id.route_preview)).setSeed(numero);
        // Número de la cuenta (por fecha), no el id interno del móvil: coincide en todos los teléfonos.
        android.text.SpannableStringBuilder name=new android.text.SpannableStringBuilder("Ruta "+numero);
        name.setSpan(new android.text.style.StyleSpan(android.graphics.Typeface.BOLD),0,name.length(),0);
        int from=name.length();
        name.append(" · ").append(new SimpleDateFormat("dd/MM/yy",Locale.getDefault()).format(new Date(start)));
        name.setSpan(new android.text.style.ForegroundColorSpan(0xff5e6861),from,name.length(),0);
        ((TextView)findViewById(R.id.route_name)).setText(name);
        long now=System.currentTimeMillis();
        long[] today=RoutePeriod.TODAY.bounds(now,TimeZone.getDefault());
        long[] yesterday=RoutePeriod.YESTERDAY.bounds(now,TimeZone.getDefault());
        String date=start>=today[0]&&start<today[1] ? getContext().getString(R.string.routes_today)
                : start>=yesterday[0]&&start<yesterday[1] ? getContext().getString(R.string.routes_yesterday)
                : new SimpleDateFormat("dd/MM/yy",Locale.getDefault()).format(new Date(start));
        ((TextView)findViewById(R.id.route_date)).setText(date+", "+
                new SimpleDateFormat("HH:mm",Locale.getDefault()).format(new Date(start)));
        setPoints(points);
        update(end,meters,count,now);
    }

    /** --------------------
     * Diseño lógico: List<RoutePoint> points --> setPoints() --> Ninguna (sin retorno).
     * Entrada: List<RoutePoint> points.
     * Salida: Ninguna (sin retorno).
     * Descripción: Sustituye los puntos de la vista previa y solicita su redibujado.
     * -------------------- */
    public void setPoints(List<RoutePoint> points) { ((RoutePreviewView)findViewById(R.id.route_preview)).setPoints(points); }

    /** --------------------
     * Diseño lógico: Route route,long now --> update() --> Ninguna (sin retorno).
     * Entrada: Route route,long now.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza estado, duración, distancia y lecturas de la tarjeta con el fin o instante actual.
     * -------------------- */
    public void update(Route route,long now) { update(route.end,route.meters,route.count,now); }

    /** --------------------
     * Diseño lógico: Long end,double meters,int count,long now --> update() --> Ninguna (sin retorno).
     * Entrada: Long end,double meters,int count,long now.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza estado, duración, distancia y lecturas de la tarjeta con el fin o instante actual.
     * -------------------- */
    private void update(Long end,double meters,int count,long now) {
        boolean active=end==null;
        this.active=active;
        pintarEstado();
        findViewById(R.id.route_chevron).setVisibility(active?GONE:VISIBLE);
        long seconds=Math.max(0,(end==null?now:end)-start)/1000;
        String duration=String.format(Locale.getDefault(),"%02d:%02d:%02d",seconds/3600,seconds/60%60,seconds%60);
        String distance=String.format(Locale.getDefault(),meters>=10000?"%.0f km":"%.1f km",meters/1000);
        ((TextView)findViewById(R.id.route_duration)).setText(duration);
        ((TextView)findViewById(R.id.route_distance)).setText(distance);
        ((TextView)findViewById(R.id.route_count)).setText(String.valueOf(count));
        setContentDescription("Ruta "+numero+", "+(active?"en curso":"finalizada")+", "+duration+
                ", "+distance+", "+count+" mediciones. Abrir resumen.");
    }
}
