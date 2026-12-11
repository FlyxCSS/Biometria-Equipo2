/*
 * Nombre: Login.java
 * Descripción: Gestiona acceso, errores y primer cambio de contraseña.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 03/11/2026.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Gestiona acceso, errores y primer cambio de contraseña.
 */
package com.example.ozora.senda.auth;

import android.content.Intent;
import android.view.View;
import android.os.Bundle;
import android.text.InputType;
import android.widget.EditText;
import android.widget.ImageButton;
import android.widget.LinearLayout;
import android.text.method.PasswordTransformationMethod;
import java.nio.charset.StandardCharsets;
import org.json.JSONObject;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

import com.example.ozora.senda.model.Worker;
import com.example.ozora.senda.network.ApiClient;
import com.example.ozora.senda.network.LogicaFake;
import com.example.ozora.senda.R;
import android.view.inputmethod.EditorInfo;
import com.example.ozora.senda.MainActivity;

public final class Login extends AuthScreen {
    private static final ExecutorService RED=Executors.newSingleThreadExecutor();
    private LogicaFake logica;
    private BiometricHelper bio;
    private boolean ocupado;
    private String tokenInicial;
    private long venceInicial;


    /** --------------------
     * Diseño lógico: Bundle state --> onCreate() --> Ninguna (sin retorno).
     * Entrada: Bundle state.
     * Salida: Ninguna (sin retorno).
     * Descripción: Reutiliza la sesión vigente; la biometría valida su credencial con el servidor al acceder de nuevo.
     * -------------------- */
    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        logica=new LogicaFake(this);
        bio=new BiometricHelper(this);
        if (SessionManager.current() != null) { abrirPanel(); return; }
        acceso(); mensaje(getIntent().getStringExtra("mensaje"));
    }


    /** --------------------
     * Diseño lógico: ninguna --> abrirPanel() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Abre el cuaderno tras un login sin cambio pendiente.
     * -------------------- */
    private void abrirPanel() {
        startActivity(new Intent(this,MainActivity.class).addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP));
        finish();
    }


    /** --------------------
     * Diseño lógico: ninguna --> onDestroy() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cancela la biometría y descarta el token temporal de primer acceso.
     * -------------------- */
    @Override protected void onDestroy() { tokenInicial=null; bio.cancelar(); super.onDestroy(); }

    /** --------------------
     * Diseño lógico: ninguna --> acceso() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Conecta el formulario de correo y contraseña con envío, recuperación y desbloqueo biométrico.
     * -------------------- */
    private void acceso() {
        mostrarFormulario();
        findViewById(R.id.auth_submit).setOnClickListener(v -> entrar());
        password.setOnEditorActionListener((v, action, event) -> {
            if (action != EditorInfo.IME_ACTION_DONE) return false;
            entrar();
            return true;
        });
        findViewById(R.id.auth_forgot).setOnClickListener(v -> {
            if (!ocupado && !bio.enCurso()) startActivity(new Intent(this, RecoveryActivity.class)
                    .putExtra("correo", email.getText().toString().trim()));
        });
        findViewById(R.id.auth_biometric).setOnClickListener(v -> {
            if (ocupado) return;
            if (!bio.activo()) { mensaje(getString(R.string.auth_bio_setup)); return; }
            if (!bio.disponible()) { mensaje("Biometría no disponible. Usa tu contraseña."); return; }
            bio.abrir(new BiometricHelper.Resultado() {

                /** --------------------
                 * Diseño lógico: String token --> aceptar() --> Ninguna (sin retorno).
                 * Entrada: String token.
                 * Salida: Ninguna (sin retorno).
                 * Descripción: Usa la credencial biométrica solo para la cuenta compatible con el correo introducido.
                 * -------------------- */
                public void aceptar(String token) {
                    // La huella abre la cuenta con la que se activó: si se ha escrito otro correo, no se usa.
                    String escrito = email.getText().toString().trim();
                    autenticar(escrito.isEmpty() ? null : escrito, null, token);
                }

                /** --------------------
                 * Diseño lógico: String texto --> error() --> Ninguna (sin retorno).
                 * Entrada: String texto.
                 * Salida: Ninguna (sin retorno).
                 * Descripción: Presenta el error de acceso recibido sin crear una sesión.
                 * -------------------- */
                public void error(String texto) { mensaje(texto); }
            });
        });
    }


    /** --------------------
     * Diseño lógico: String texto --> mensaje() --> Ninguna (sin retorno).
     * Entrada: String texto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Muestra los fallos de acceso mediante un aviso y evita repetir el mensaje de espera.
     * -------------------- */
    @Override protected void mensaje(String texto) {
        super.mensaje(null);
        if (texto != null && !texto.equals(getString(R.string.auth_busy))) aviso(texto, false);
    }


    /** --------------------
     * Diseño lógico: ninguna --> entrar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Valida correo y contraseña antes de iniciar la autenticación e impide envíos simultáneos.
     * -------------------- */
    private void entrar() {
        if (ocupado || bio.enCurso()) return;
        String correo = email.getText().toString().trim();
        String clave = password.getText().toString();
        if (!android.util.Patterns.EMAIL_ADDRESS.matcher(correo).matches()) {
            email.setError(getString(R.string.auth_email_invalid));
            aviso(correo.isEmpty() ? "Introduce tu correo y contraseña." : getString(R.string.auth_email_invalid), false);
            email.requestFocus();
            return;
        }
        if (clave.isEmpty()) {
            password.setError("Introduce tu contraseña.");
            aviso("Introduce tu contraseña.", false);
            password.requestFocus();
            return;
        }
        autenticar(correo, clave, null);
    }



    /** --------------------
     * Diseño lógico: correo: Text, clave: Text, guardado: Text --> autenticar() -->
     * Descripción: Verifica sesión y deriva al primer cambio antes de guardar el acceso al panel
     * -------------------- */
    /** --------------------
     * Diseño lógico: String correo --> ocultarCorreo() --> String.
     * Entrada: String correo.
     * Salida: String.
     * Descripción: "julia.valen@upv.es" -> "ju•••@upv.es": identifica la cuenta sin mostrar el correo completo.
     * -------------------- */
    private static String ocultarCorreo(String correo) {
        int arroba=correo.indexOf('@');
        if(arroba<=0) return correo;
        return correo.substring(0,Math.min(2,arroba))+"•••"+correo.substring(arroba);
    }

    /** --------------------
     * Diseño lógico: String correo,String clave,String guardado --> autenticar() --> Ninguna (sin retorno).
     * Entrada: String correo,String clave,String guardado.
     * Salida: Ninguna (sin retorno).
     * Descripción: Autentica por credenciales o sesión guardada en segundo plano y navega solo con respuesta válida.
     * -------------------- */
    private void autenticar(String correo,String clave,String guardado) {
        if(ocupado) return;
        ocupado=true; mostrarEspera(true); mensaje(getString(R.string.auth_busy));
        RED.execute(()->{
            try {
                JSONObject d=guardado==null ? logica.iniciarSesion(new JSONObject().put("correo",correo).put("contrasena",clave))
                    : logica.consultarSesion(guardado);
                JSONObject u=d.getJSONObject("usuario");
                String cuentaBio=u.optString("email","");
                if(guardado!=null && correo!=null && cuentaBio.isEmpty()) {
                    throw new ApiClient.Error(409,"No se ha podido verificar la cuenta de la biometría. Usa tu contraseña.");
                }
                if(guardado!=null && correo!=null && !cuentaBio.isEmpty() && !correo.equalsIgnoreCase(cuentaBio)) {
                    // 409: no borra la biometría guardada, solo impide entrar en una cuenta distinta a la escrita.
                    throw new ApiClient.Error(409,"La biometría de este móvil pertenece a otra cuenta ("+ocultarCorreo(cuentaBio)
                            +"). Para entrar como "+correo+", usa tu contraseña.");
                }
                if(!"trabajador".equals(u.getString("rol"))) throw new ApiClient.Error(403,"Esta aplicación requiere una cuenta de trabajador.");
                String nuevo=guardado==null ? d.getString("token") : guardado;
                long fin=SessionManager.instante(d.getString("expira_en"));
                if(fin<=System.currentTimeMillis()) throw new ApiClient.Error(401,"Sesión caducada.");
                int uid=u.getInt("id_usuario"), pid=u.getInt("id_parque"); String n=u.getString("nombre");
                if (uid <= 0 || pid <= 0 || nuevo.trim().isEmpty())
                    throw new ApiClient.Error(401, "La respuesta del servidor no contiene una sesión válida.");
                boolean cambioInicial=u.optBoolean("debe_cambiar_contrasena",false);
                runOnUiThread(()->{
                    if(isDestroyed() || isFinishing()) return;
                    mostrarEspera(false);
                    password.setText("");
                    if(guardado==null) bio.borrar();
                    if(cambioInicial) {
                        bio.borrar();
                        tokenInicial=nuevo; venceInicial=fin; ocupado=false;
                        primerAcceso(correo);
                        return;
                    }
                    cerrarAviso();
                    SessionManager.open(new Worker(uid,pid,n),fin,nuevo);
                    if (correo != null) getSharedPreferences("campo-" + uid + "-" + pid, MODE_PRIVATE)
                            .edit().putString("account_email", correo).apply();
                    ocupado=false;
                    if (guardado == null) {
                        startActivity(new Intent(this, BiometricSetupActivity.class).putExtra("from_login", true));
                        finish();
                    } else abrirPanel();
                });
            } catch(Exception e) {
                runOnUiThread(()->{
                    if(isDestroyed() || isFinishing()) return;
                    ocupado=false; mostrarEspera(false);
                    if(guardado!=null && e instanceof ApiClient.Error && (((ApiClient.Error)e).status==401 || ((ApiClient.Error)e).status==403)) {
                        bio.borrar(); acceso();
                    }
                    mensaje(e instanceof ApiClient.Error ? e.getMessage() : "No se pudo comprobar la sesión. Revisa la conexión y el servidor.");
                });
            }
        });
    }



    /** --------------------
     * Diseño lógico: EditText clave --> agregarClave() --> Ninguna (sin retorno).
     * Entrada: EditText clave.
     * Salida: Ninguna (sin retorno).
     * Descripción: Añade un icono de ojo con nombre accesible sin cambiar el texto escrito.
     * -------------------- */
    private void agregarClave(EditText clave) {
        LinearLayout fila=new LinearLayout(this);
        fila.setGravity(android.view.Gravity.CENTER_VERTICAL);
        fila.addView(clave,new LinearLayout.LayoutParams(0,LinearLayout.LayoutParams.WRAP_CONTENT,1));
        ImageButton ojo=new ImageButton(this);
        ojo.setImageResource(android.R.drawable.ic_menu_view);
        ojo.setContentDescription("Mostrar contraseña");
        ojo.setOnClickListener(v->{
            boolean mostrar=clave.getTransformationMethod() instanceof PasswordTransformationMethod;
            clave.setTransformationMethod(mostrar ? null : PasswordTransformationMethod.getInstance());
            clave.setSelection(clave.length());
            ojo.setContentDescription(mostrar ? "Ocultar contraseña" : "Mostrar contraseña");
        });
        fila.addView(ojo,new LinearLayout.LayoutParams(dp(48),dp(48)));
        contenido.addView(fila);
    }



    /** --------------------
     * Diseño lógico: String correo --> primerAcceso() --> Ninguna (sin retorno).
     * Entrada: String correo.
     * Salida: Ninguna (sin retorno).
     * Descripción: Solicita la clave actual y la nueva; el token temporal no abre recorridos ni biometría.
     * -------------------- */
    private void primerAcceso(String correo) {
        // Misma estética que el resto del acceso: bosque, tarjeta blanca, campos con ojo y botón menta.
        setContentView(R.layout.activity_first_password);
        protegerBarras(findViewById(R.id.inicial_scroll));
        EditText actual=findViewById(R.id.inicial_actual);
        EditText nueva=findViewById(R.id.inicial_nueva);
        EditText repetir=findViewById(R.id.inicial_repetir);
        ojoContrasena(actual); ojoContrasena(nueva); ojoContrasena(repetir);
        View progreso=findViewById(R.id.inicial_progreso);
        View guardar=findViewById(R.id.inicial_guardar);
        Runnable volver=()->{
            if(ocupado) return;
            String anterior=tokenInicial; tokenInicial=null;
            if(anterior!=null) RED.execute(()->{
                try { logica.cerrarSesion(anterior); }
                catch(Exception ignorado) { /* El token sigue limitado por su caducidad en PHP. */ }
            });
            acceso();
        };
        findViewById(R.id.inicial_volver).setOnClickListener(v->volver.run());
        findViewById(R.id.inicial_cancelar).setOnClickListener(v->volver.run());
        repetir.setOnEditorActionListener((v,accion,evento)->{
            if(accion!=EditorInfo.IME_ACTION_DONE) return false;
            guardar.performClick(); return true;
        });
        guardar.setOnClickListener(v->{
            if(ocupado) return;
            String valor=nueva.getText().toString(), anterior=actual.getText().toString();
            String problema=ReglasContrasena.problema(valor, correo);
            if(problema!=null) { nueva.setError(problema); nueva.requestFocus(); mensaje(problema); return; }
            if(valor.equals(anterior)) { nueva.setError("Debe ser distinta de la inicial."); mensaje("La nueva contraseña debe ser distinta de la inicial."); return; }
            if(!valor.equals(repetir.getText().toString())) { repetir.setError("No coincide."); repetir.requestFocus(); mensaje("Las dos contraseñas nuevas no coinciden."); return; }
            if(tokenInicial==null || System.currentTimeMillis()>=venceInicial) {
                tokenInicial=null; acceso(); mensaje("La sesión ha caducado. Vuelve a entrar con tu contraseña inicial."); return;
            }
            ocupado=true;
            progreso.setVisibility(View.VISIBLE); guardar.setEnabled(false);
            String token=tokenInicial;
            RED.execute(()->{
                try {
                    logica.cambiarContrasena(token,new JSONObject()
                            .put("contrasena_actual",anterior).put("contrasena_nueva",valor));
                    runOnUiThread(()->{
                        if(isDestroyed() || isFinishing()) return;
                        tokenInicial=null; ocupado=false; SessionManager.clear(); bio.borrar();
                        actual.setText(""); nueva.setText(""); repetir.setText("");
                        acceso(); mensaje("Contraseña cambiada. Inicia sesión con la nueva contraseña.");
                    });
                } catch(Exception error) {
                    runOnUiThread(()->{
                        if(isDestroyed() || isFinishing()) return;
                        ocupado=false;
                        progreso.setVisibility(View.GONE); guardar.setEnabled(true);
                        if(error instanceof ApiClient.Error && ((ApiClient.Error)error).status==401) {
                            tokenInicial=null; acceso();
                        }
                        mensaje(error instanceof ApiClient.Error ? error.getMessage() : "No se pudo confirmar el cambio. Revisa la conexión; si ya se guardó, entra con la nueva clave.");
                    });
                }
            });
        });
    }
}
