/*
 * Nombre: AsistenteActivity.java
 * Descripción: Chat del asistente ambiental: cruza las mediciones del trabajador con calidad del aire y tiempo.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 30/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Pantalla de conversación sobre POST /api/v1/asistente, con fuentes y aviso orientativo.
 */
package com.example.ozora.senda.ui;

import android.content.Intent;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.os.Bundle;
import android.text.SpannableStringBuilder;
import android.text.Spanned;
import android.text.method.LinkMovementMethod;
import android.text.style.ForegroundColorSpan;
import android.text.style.RelativeSizeSpan;
import android.text.style.StyleSpan;
import android.text.style.URLSpan;
import android.view.Gravity;
import android.view.View;
import android.view.inputmethod.EditorInfo;
import android.widget.EditText;
import android.widget.HorizontalScrollView;
import android.widget.ImageButton;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import com.example.ozora.senda.R;
import com.example.ozora.senda.auth.Login;
import com.example.ozora.senda.auth.SessionManager;
import com.example.ozora.senda.network.ApiClient;
import com.example.ozora.senda.network.LogicaFake;
import com.google.android.material.button.MaterialButton;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.regex.Matcher;
import java.util.regex.Pattern;
import org.json.JSONArray;
import org.json.JSONObject;

/** Conversación en memoria: se pierde al salir de la pantalla, igual que en la web. */
public final class AsistenteActivity extends FieldScreen {
    private static final String[] SUGERENCIAS = {
            "Resume mis mediciones de esta semana", "¿Cómo está el aire ahora mismo?", "¿Por qué el ozono sube por la tarde?"};
    private static final Pattern FORMATO = Pattern.compile("\\*\\*([^*]+)\\*\\*|_([^_]+)_");

    private final ExecutorService hilo = Executors.newSingleThreadExecutor();
    private final JSONArray historial = new JSONArray();
    private SessionManager session;
    private LinearLayout mensajes;
    private ScrollView desplazamiento;
    private HorizontalScrollView sugerencias;
    private EditText pregunta;
    private MaterialButton enviar;
    private boolean ocupado;


    /** --------------------
     * Diseño lógico: Bundle state --> onCreate() --> Ninguna (sin retorno).
     * Entrada: Bundle state.
     * Salida: Ninguna (sin retorno).
     * Descripción: Construye la pantalla del chat con cabecera, conversación, sugerencias y campo de pregunta.
     * -------------------- */
    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        session = SessionManager.current();
        if (session == null) { volverAlAcceso(); return; }

        LinearLayout raiz = new LinearLayout(this);
        raiz.setOrientation(LinearLayout.VERTICAL);
        raiz.setBackgroundColor(getColor(R.color.senda_surface));

        // Cabecera: volver + título.
        LinearLayout cabecera = new LinearLayout(this);
        cabecera.setGravity(Gravity.CENTER_VERTICAL);
        cabecera.setPadding(dp(8), dp(10), dp(16), dp(10));
        ImageButton volver = new ImageButton(this);
        volver.setImageResource(R.drawable.ic_s_back);
        volver.setBackground(null);
        volver.setContentDescription("Volver");
        volver.setPadding(dp(12), dp(12), dp(12), dp(12));
        volver.setOnClickListener(v -> finish());
        LinearLayout titulos = new LinearLayout(this);
        titulos.setOrientation(LinearLayout.VERTICAL);
        TextView ceja = etiqueta("ASISTENTE AMBIENTAL", 11, true, getColor(R.color.senda_moderate));
        ceja.setLetterSpacing(0.12f);
        TextView titulo = etiqueta("Pregunta sobre el aire", 20, true, getColor(R.color.senda_ink));
        TextView sub = etiqueta("Tus mediciones + calidad del aire + tiempo", 13, false, getColor(R.color.senda_muted));
        titulos.addView(ceja); titulos.addView(titulo); titulos.addView(sub);
        cabecera.addView(volver);
        cabecera.addView(titulos, new LinearLayout.LayoutParams(0, -2, 1));
        raiz.addView(cabecera);

        // Conversación.
        desplazamiento = new ScrollView(this);
        desplazamiento.setFillViewport(true);
        desplazamiento.setClipToPadding(false);
        mensajes = new LinearLayout(this);
        mensajes.setOrientation(LinearLayout.VERTICAL);
        mensajes.setPadding(dp(16), dp(8), dp(16), dp(12));
        desplazamiento.addView(mensajes);
        raiz.addView(desplazamiento, new LinearLayout.LayoutParams(-1, 0, 1));

        // Sugerencias (desaparecen tras la primera pregunta).
        sugerencias = new HorizontalScrollView(this);
        sugerencias.setHorizontalScrollBarEnabled(false);
        LinearLayout fila = new LinearLayout(this);
        fila.setPadding(dp(16), dp(4), dp(8), dp(4));
        for (String texto : SUGERENCIAS) {
            MaterialButton chip = new MaterialButton(this, null, com.google.android.material.R.attr.materialButtonOutlinedStyle);
            chip.setText(texto);
            chip.setAllCaps(false);
            chip.setTypeface(inter(this, true));
            chip.setTextSize(13);
            chip.setTextColor(getColor(R.color.senda_ink));
            chip.setStrokeColorResource(R.color.senda_stroke);
            chip.setBackgroundTintList(android.content.res.ColorStateList.valueOf(getColor(R.color.senda_card)));
            chip.setCornerRadius(dp(20));
            chip.setOnClickListener(v -> { pregunta.setText(texto); enviarPregunta(); });
            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(-2, -2);
            lp.setMarginEnd(dp(8));
            fila.addView(chip, lp);
        }
        sugerencias.addView(fila);
        raiz.addView(sugerencias);

        // Campo de pregunta + enviar.
        LinearLayout entrada = new LinearLayout(this);
        entrada.setGravity(Gravity.BOTTOM);
        entrada.setPadding(dp(16), dp(6), dp(16), dp(4));
        pregunta = new EditText(this);
        pregunta.setHint("Escribe tu pregunta…");
        pregunta.setTypeface(inter(this, false));
        pregunta.setTextSize(15);
        pregunta.setTextColor(getColor(R.color.senda_ink));
        pregunta.setHintTextColor(getColor(R.color.senda_hint));
        pregunta.setMaxLines(4);
        pregunta.setFilters(new android.text.InputFilter[]{new android.text.InputFilter.LengthFilter(1000)});
        pregunta.setInputType(android.text.InputType.TYPE_CLASS_TEXT | android.text.InputType.TYPE_TEXT_FLAG_CAP_SENTENCES
                | android.text.InputType.TYPE_TEXT_FLAG_MULTI_LINE);
        pregunta.setImeOptions(EditorInfo.IME_ACTION_SEND);
        pregunta.setRawInputType(android.text.InputType.TYPE_CLASS_TEXT | android.text.InputType.TYPE_TEXT_FLAG_CAP_SENTENCES);
        pregunta.setOnEditorActionListener((v, accion, evento) -> {
            if (accion == EditorInfo.IME_ACTION_SEND) { enviarPregunta(); return true; }
            return false;
        });
        pregunta.setBackground(fondo(getColor(R.color.senda_card), getColor(R.color.senda_stroke), 22));
        pregunta.setPadding(dp(16), dp(12), dp(16), dp(12));
        enviar = new MaterialButton(this);
        enviar.setText("Enviar");
        enviar.setAllCaps(false);
        enviar.setTypeface(inter(this, true));
        enviar.setCornerRadius(dp(22));
        enviar.setBackgroundTintList(android.content.res.ColorStateList.valueOf(getColor(R.color.senda_ink)));
        enviar.setOnClickListener(v -> enviarPregunta());
        LinearLayout.LayoutParams lpBoton = new LinearLayout.LayoutParams(-2, dp(48));
        lpBoton.setMarginStart(dp(8));
        entrada.addView(pregunta, new LinearLayout.LayoutParams(0, -2, 1));
        entrada.addView(enviar, lpBoton);
        raiz.addView(entrada);

        TextView pie = etiqueta("Información orientativa. No sustituye a fuentes oficiales ni a consejo médico.",
                11, false, getColor(R.color.senda_muted));
        pie.setPadding(dp(20), dp(2), dp(20), dp(10));
        raiz.addView(pie);

        setContentView(raiz);
        protegerBarras(raiz);

        String nombre = session.worker.name == null ? "" : session.worker.name.trim().split("\\s+")[0];
        burbuja(false, "Hola" + (nombre.isEmpty() ? "" : ", " + nombre) + ". Puedo consultar tus mediciones de SENDA, "
                + "la calidad del aire y el tiempo en la zona. ¿Qué quieres saber?", null, null);
    }


    /** --------------------
     * Diseño lógico: ninguna --> enviarPregunta() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Envía la pregunta fuera del hilo de interfaz y pinta la respuesta o el error.
     * -------------------- */
    private void enviarPregunta() {
        String texto = pregunta.getText().toString().trim();
        if (ocupado || texto.length() < 2) return;
        ocupado = true;
        enviar.setEnabled(false);
        sugerencias.setVisibility(View.GONE);
        pregunta.setText("");
        burbuja(true, texto, null, null);
        TextView espera = burbuja(false, "Consultando las fuentes…", null, null);
        espera.setAlpha(0.7f);
        SessionManager sesion = session;
        JSONArray contexto = ultimos(historial, 10);
        hilo.execute(() -> {
            JSONObject datos = null;
            String error = null;
            int estado = 0;
            try {
                datos = new LogicaFake(this).preguntarAsistente(sesion.token, texto, contexto);
            } catch (ApiClient.Error e) {
                error = e.getMessage(); estado = e.status;
            } catch (Exception e) {
                error = "No se ha podido contactar con el asistente. Comprueba la conexión.";
            }
            JSONObject respuesta = datos;
            String fallo = error;
            int codigo = estado;
            runOnUiThread(() -> {
                if (isDestroyed() || SessionManager.current() != sesion) return;
                mensajes.removeView(espera);
                ocupado = false;
                enviar.setEnabled(true);
                if (codigo == 401) { volverAlAcceso(); return; }
                if (respuesta == null) { burbujaError(fallo); return; }
                String contenido = respuesta.optString("respuesta", "");
                burbuja(false, contenido, respuesta.optJSONArray("fuentes"), respuesta.optString("modo", ""));
                try {
                    historial.put(new JSONObject().put("rol", "usuario").put("texto", texto));
                    historial.put(new JSONObject().put("rol", "asistente").put("texto", contenido));
                } catch (org.json.JSONException ignorado) { /* El historial solo da contexto. */ }
            });
        });
    }


    /** --------------------
     * Diseño lógico: JSONArray todo, int n --> ultimos() --> JSONArray.
     * Entrada: JSONArray todo, int n.
     * Salida: JSONArray.
     * Descripción: Últimos n turnos del historial.
     * -------------------- */
    private static JSONArray ultimos(JSONArray todo, int n) {
        JSONArray parte = new JSONArray();
        for (int i = Math.max(0, todo.length() - n); i < todo.length(); i++) parte.put(todo.opt(i));
        return parte;
    }


    /** --------------------
     * Diseño lógico: boolean usuario, String texto, JSONArray fuentes, String modo --> burbuja() --> TextView.
     * Entrada: boolean usuario, String texto, JSONArray fuentes, String modo.
     * Salida: TextView.
     * Descripción: Añade un mensaje con el estilo de su autor, fuentes enlazables y etiqueta de modo.
     * -------------------- */
    private TextView burbuja(boolean usuario, String texto, JSONArray fuentes, String modo) {
        TextView vista = new TextView(this);
        vista.setTypeface(inter(this, false));
        vista.setTextSize(15);
        vista.setLineSpacing(0, 1.25f);
        vista.setPadding(dp(14), dp(10), dp(14), dp(10));
        int tinta = usuario ? getColor(R.color.white) : getColor(R.color.senda_ink);
        vista.setTextColor(tinta);
        vista.setBackground(usuario ? fondo(getColor(R.color.senda_ink), getColor(R.color.senda_ink), 18)
                : fondo(getColor(R.color.senda_card), getColor(R.color.senda_divider), 18));
        SpannableStringBuilder s = usuario ? new SpannableStringBuilder(texto) : conFormato(texto);
        if (fuentes != null && fuentes.length() > 0) {
            s.append("\n\nFuentes: ");
            int inicio = s.length() - "Fuentes: ".length();
            for (int i = 0; i < fuentes.length(); i++) {
                String f = fuentes.optString(i);
                if (i > 0) s.append(" · ");
                int a = s.length();
                if (f.matches("https?://.+")) {
                    s.append(android.net.Uri.parse(f).getHost() == null ? f : android.net.Uri.parse(f).getHost().replaceFirst("^www\\.", ""));
                    s.setSpan(new URLSpan(f), a, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
                } else {
                    s.append(f);
                }
            }
            s.setSpan(new RelativeSizeSpan(0.82f), inicio, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
            s.setSpan(new ForegroundColorSpan(getColor(R.color.senda_muted)), inicio, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
            vista.setMovementMethod(LinkMovementMethod.getInstance());
        }
        if ("demostracion".equals(modo)) {
            s.append("\n");
            int a = s.length();
            s.append("MODO DEMOSTRACIÓN");
            s.setSpan(new StyleSpan(Typeface.BOLD), a, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
            s.setSpan(new RelativeSizeSpan(0.72f), a, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
            s.setSpan(new ForegroundColorSpan(getColor(R.color.senda_moderate)), a, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
        }
        vista.setText(s);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(-2, -2);
        lp.gravity = usuario ? Gravity.END : Gravity.START;
        lp.topMargin = dp(8);
        if (usuario) lp.setMarginStart(dp(48)); else lp.setMarginEnd(dp(32));
        mensajes.addView(vista, lp);
        desplazamiento.post(() -> desplazamiento.fullScroll(View.FOCUS_DOWN));
        return vista;
    }


    /** --------------------
     * Diseño lógico: String texto --> burbujaError() --> Ninguna (sin retorno).
     * Entrada: String texto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Añade una burbuja de respuesta con el color de error y un texto alternativo cuando falta el mensaje.
     * -------------------- */
    private void burbujaError(String texto) {
        TextView vista = burbuja(false, texto == null ? "No se ha podido responder." : texto, null, null);
        vista.setTextColor(getColor(R.color.status_error));
        vista.setBackground(fondo(getColor(R.color.status_error_surface), getColor(R.color.status_error_surface), 18));
    }


    /** --------------------
     * Diseño lógico: String texto --> conFormato() --> SpannableStringBuilder.
     * Entrada: String texto.
     * Salida: SpannableStringBuilder.
     * Descripción: Texto plano con **negrita** y _cursiva_; nunca interpreta HTML.
     * -------------------- */
    private SpannableStringBuilder conFormato(String texto) {
        SpannableStringBuilder s = new SpannableStringBuilder();
        Matcher m = FORMATO.matcher(texto);
        int ultimo = 0;
        while (m.find()) {
            s.append(texto, ultimo, m.start());
            int a = s.length();
            boolean negrita = m.group(1) != null;
            s.append(negrita ? m.group(1) : m.group(2));
            s.setSpan(new StyleSpan(negrita ? Typeface.BOLD : Typeface.ITALIC), a, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
            if (!negrita) {
                s.setSpan(new ForegroundColorSpan(getColor(R.color.senda_muted)), a, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
                s.setSpan(new RelativeSizeSpan(0.88f), a, s.length(), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
            }
            ultimo = m.end();
        }
        s.append(texto, ultimo, texto.length());
        return s;
    }


    /** --------------------
     * Diseño lógico: String texto, int tam, boolean negrita, int color --> etiqueta() --> TextView.
     * Entrada: String texto, int tam, boolean negrita, int color.
     * Salida: TextView.
     * Descripción: Devuelve t calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private TextView etiqueta(String texto, int tam, boolean negrita, int color) {
        TextView t = new TextView(this);
        t.setText(texto);
        t.setTextSize(tam);
        t.setTypeface(inter(this, negrita));
        t.setTextColor(color);
        return t;
    }


    /** --------------------
     * Diseño lógico: int relleno, int borde, int radio --> fondo() --> GradientDrawable.
     * Entrada: int relleno, int borde, int radio.
     * Salida: GradientDrawable.
     * Descripción: Devuelve g calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private GradientDrawable fondo(int relleno, int borde, int radio) {
        GradientDrawable g = new GradientDrawable();
        g.setColor(relleno);
        g.setStroke(dp(1), borde);
        g.setCornerRadius(dp(radio));
        return g;
    }


    /** --------------------
     * Diseño lógico: ninguna --> volverAlAcceso() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Sesión caducada: limpiar y volver al acceso, como el resto de pantallas.
     * -------------------- */
    private void volverAlAcceso() {
        SessionManager.clear();
        startActivity(new Intent(this, Login.class).setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK)
                .putExtra("mensaje", "Vuelve a identificarte."));
        finish();
    }


    /** --------------------
     * Diseño lógico: ninguna --> onDestroy() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Libera los recursos y callbacks de la pantalla antes de destruirla.
     * -------------------- */
    @Override protected void onDestroy() {
        hilo.shutdownNow();
        super.onDestroy();
    }
}
