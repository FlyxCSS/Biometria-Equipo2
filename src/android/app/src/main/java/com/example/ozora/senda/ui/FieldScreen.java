/*
 * Nombre: FieldScreen.java
 * Descripción: Centraliza componentes visuales de campo, avisos, tipografía y protección de barras del sistema.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de FieldScreen con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.ui;

import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.view.View;
import android.widget.TextView;
import android.widget.EditText;
import android.widget.ScrollView;
import android.widget.LinearLayout;
import android.widget.Button;
import androidx.activity.EdgeToEdge;
import androidx.activity.SystemBarStyle;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowInsetsCompat;

public abstract class FieldScreen extends AppCompatActivity {
    private static final int BOSQUE=0xff234d39, TEXTO=0xff20372b;
    protected LinearLayout contenido;
    private TextView error;
    private com.google.android.material.snackbar.Snackbar aviso;

    /** Un único aviso temporal por pantalla, sin acumular mensajes al pulsar repetidamente. */

    /** --------------------
     * Diseño lógico: String texto, boolean correcto --> aviso() --> Ninguna (sin retorno).
     * Entrada: String texto, boolean correcto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Muestra un Snackbar accesible si la pantalla es válida y no hay otro aviso en cola.
     * -------------------- */
    protected void aviso(String texto, boolean correcto) {
        if (texto == null || texto.isEmpty() || isFinishing() || isDestroyed()
                || (aviso != null && aviso.isShownOrQueued())) return;
        aviso = com.google.android.material.snackbar.Snackbar.make(
                findViewById(android.R.id.content), texto, 3000);
        View nav = findViewById(com.example.ozora.senda.R.id.bottom_navigation);
        if (nav != null && nav.isShown()) aviso.setAnchorView(nav);
        GradientDrawable fondo = new GradientDrawable();
        fondo.setColor(getColor(correcto ? com.example.ozora.senda.R.color.status_success_surface : com.example.ozora.senda.R.color.status_error_surface));
        fondo.setStroke(dp(1), getColor(correcto ? com.example.ozora.senda.R.color.status_success_accent : com.example.ozora.senda.R.color.status_error));
        fondo.setCornerRadius(dp(16));
        View view = aviso.getView();
        view.setBackgroundTintList(null);
        view.setBackground(fondo);
        TextView textoAviso = view.findViewById(com.google.android.material.R.id.snackbar_text);
        textoAviso.setMaxLines(5);
        aviso.setTextColor(getColor(correcto ? com.example.ozora.senda.R.color.status_success : com.example.ozora.senda.R.color.status_error));
        aviso.setAnimationMode(com.google.android.material.snackbar.Snackbar.ANIMATION_MODE_SLIDE);
        aviso.show();
    }


    /** --------------------
     * Diseño lógico: ninguna --> cerrarAviso() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cierra y descarta la referencia al Snackbar actual.
     * -------------------- */
    protected void cerrarAviso() {
        if (aviso != null) { aviso.dismiss(); aviso = null; }
    }


    /** --------------------
     * Diseño lógico: ninguna --> onStop() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Detiene las escuchas o refrescos asociados a la pantalla al dejar de estar visible.
     * -------------------- */
    @Override protected void onStop() {
        cerrarAviso();
        super.onStop();
    }
    /** Inter incluida en la app; el peso no depende de la fuente del fabricante. */

    /** --------------------
     * Diseño lógico: android.content.Context context, boolean bold --> inter() --> Typeface.
     * Entrada: android.content.Context context, boolean bold.
     * Salida: Typeface.
     * Descripción: Carga la fuente Inter con el peso solicitado o utiliza la tipografía de sistema como alternativa.
     * -------------------- */
    public static Typeface inter(android.content.Context context, boolean bold) {
        Typeface base = androidx.core.content.res.ResourcesCompat.getFont(context, com.example.ozora.senda.R.font.inter);
        if (base == null) return bold ? Typeface.DEFAULT_BOLD : Typeface.DEFAULT;
        if (android.os.Build.VERSION.SDK_INT >= 28) return Typeface.create(base, bold ? 700 : 400, false);
        return Typeface.create(base, bold ? Typeface.BOLD : Typeface.NORMAL);
    }


    /** --------------------
     * Diseño lógico: EditText campo --> ojoContrasena() --> Ninguna (sin retorno).
     * Entrada: EditText campo.
     * Salida: Ninguna (sin retorno).
     * Descripción: Ojo para mostrar u ocultar una contraseña dentro de su TextInputLayout. Se gestiona a mano para que funcione aunque el campo tenga estilos propios (sin borde, una línea…).
     * -------------------- */
    public static void ojoContrasena(EditText campo) {
        android.view.ViewParent padre = campo.getParent();
        while (padre != null && !(padre instanceof com.google.android.material.textfield.TextInputLayout)) padre = padre.getParent();
        if (padre == null) return;
        com.google.android.material.textfield.TextInputLayout caja = (com.google.android.material.textfield.TextInputLayout) padre;
        caja.setEndIconMode(com.google.android.material.textfield.TextInputLayout.END_ICON_CUSTOM);
        caja.setEndIconDrawable(com.example.ozora.senda.R.drawable.ic_s_eye);
        caja.setEndIconContentDescription("Mostrar contraseña");
        caja.setEndIconOnClickListener(v -> {
            boolean oculta = campo.getTransformationMethod() instanceof android.text.method.PasswordTransformationMethod;
            int cursor = campo.getSelectionEnd();
            campo.setTransformationMethod(oculta ? android.text.method.HideReturnsTransformationMethod.getInstance()
                    : android.text.method.PasswordTransformationMethod.getInstance());
            if (cursor >= 0) campo.setSelection(Math.min(cursor, campo.length()));
            caja.setEndIconDrawable(oculta ? com.example.ozora.senda.R.drawable.ic_s_eye_off : com.example.ozora.senda.R.drawable.ic_s_eye);
            caja.setEndIconContentDescription(oculta ? "Ocultar contraseña" : "Mostrar contraseña");
        });
    }

    /** --------------------
     * Diseño lógico: int n --> dp() --> int.
     * Entrada: int n.
     * Salida: int.
     * Descripción: Convierte la longitud en dp a píxeles según la densidad de la pantalla.
     * -------------------- */
    protected int dp(int n) { return Math.round(n*getResources().getDisplayMetrics().density); }
    /** Una sola aplicación de insets por ventana, también para recortes laterales e IME. */

    /** --------------------
     * Diseño lógico: View root --> protegerBarras() --> Ninguna (sin retorno).
     * Entrada: View root.
     * Salida: Ninguna (sin retorno).
     * Descripción: Aplica colores e insets para evitar que los controles queden bajo las barras de Android.
     * -------------------- */
    protected void protegerBarras(View root) {
        int superficie = getColor(com.example.ozora.senda.R.color.senda_surface);
        EdgeToEdge.enable(this, SystemBarStyle.light(superficie, 0xff20372b),
                SystemBarStyle.light(superficie, 0xff20372b));
        ViewCompat.setOnApplyWindowInsetsListener(root, (view, insets) -> {
            Insets safe = insets.getInsets(WindowInsetsCompat.Type.systemBars()
                    | WindowInsetsCompat.Type.displayCutout() | WindowInsetsCompat.Type.ime());
            view.setPadding(safe.left, safe.top, safe.right, safe.bottom);
            return WindowInsetsCompat.CONSUMED;
        });
        ViewCompat.requestApplyInsets(root);
    }


    /** --------------------
     * Diseño lógico: String titulo --> pagina() --> Ninguna (sin retorno).
     * Entrada: String titulo.
     * Salida: Ninguna (sin retorno).
     * Descripción: Crea la página desplazable, su contenedor vertical y la cabecera con retorno.
     * -------------------- */
    protected void pagina(String titulo) {
        ScrollView scroll=new ScrollView(this); scroll.setFillViewport(true); scroll.setBackgroundColor(getColor(com.example.ozora.senda.R.color.senda_surface));
        contenido=new LinearLayout(this); contenido.setOrientation(LinearLayout.VERTICAL);
        contenido.setPadding(dp(22),dp(24),dp(22),dp(24)); scroll.addView(contenido); setContentView(scroll); protegerBarras(scroll);
        texto("S E N D A    /    OZORA",13,true); texto(titulo,29,true);
    }

    /** --------------------
     * Diseño lógico: String valor,int tam,boolean negrita --> texto() --> TextView.
     * Entrada: String valor,int tam,boolean negrita.
     * Salida: TextView.
     * Descripción: Añade un TextView con el contenido, tamaño y peso solicitados.
     * -------------------- */
    protected TextView texto(String valor,int tam,boolean negrita) {
        TextView t=new TextView(this); t.setText(valor); t.setTextSize(tam); t.setTextColor(TEXTO);
        t.setPadding(0,dp(6),0,dp(6)); t.setTypeface(inter(this,negrita));
        contenido.addView(t); return t;
    }

    /** --------------------
     * Diseño lógico: String titulo,int tam --> tarjeta() --> TextView.
     * Entrada: String titulo,int tam.
     * Salida: TextView.
     * Descripción: Añade una etiqueta y un campo de valor con fondo redondeado.
     * -------------------- */
    protected TextView tarjeta(String titulo,int tam) {
        texto(titulo,14,true); TextView t=texto("",tam,false);
        GradientDrawable fondo=new GradientDrawable(); fondo.setColor(0xffe4ecde); fondo.setCornerRadius(dp(12));
        t.setBackground(fondo); t.setPadding(dp(16),dp(12),dp(16),dp(12)); return t;
    }

    /** --------------------
     * Diseño lógico: String label,Runnable click --> boton() --> Button.
     * Entrada: String label,Runnable click.
     * Salida: Button.
     * Descripción: Añade un botón del tema y conecta su acción de pulsación.
     * -------------------- */
    protected Button boton(String label,Runnable click) {
        Button b=new Button(this); b.setText(label); b.setAllCaps(false); b.setTextColor(-1);
        b.setBackgroundTintList(android.content.res.ColorStateList.valueOf(BOSQUE));
        b.setOnClickListener(v->click.run()); contenido.addView(b); return b;
    }

    /** --------------------
     * Diseño lógico: String hint,int tipo --> campo() --> EditText.
     * Entrada: String hint,int tipo.
     * Salida: EditText.
     * Descripción: Añade un EditText de una línea con el tipo de entrada indicado.
     * -------------------- */
    protected EditText campo(String hint,int tipo) {
        EditText e=new EditText(this); e.setSingleLine(true); e.setInputType(tipo); e.setHint(hint);
        e.setTextColor(TEXTO); e.setHintTextColor(0xff536855); e.setBackgroundTintList(android.content.res.ColorStateList.valueOf(BOSQUE));
        return e;
    }

    /** --------------------
     * Diseño lógico: ninguna --> mensajes() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Crea la región accesible para mensajes de validación.
     * -------------------- */
    protected void mensajes() {
        error=texto("",15,false); error.setTextColor(getColor(com.example.ozora.senda.R.color.status_error));
        error.setAccessibilityLiveRegion(View.ACCESSIBILITY_LIVE_REGION_POLITE);
    }

    /** --------------------
     * Diseño lógico: String s --> mensaje() --> Ninguna (sin retorno).
     * Entrada: String s.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza el mensaje si la pantalla y el campo de aviso siguen disponibles.
     * -------------------- */
    protected void mensaje(String s) { if(!isDestroyed() && error!=null) error.setText(s); }
}
