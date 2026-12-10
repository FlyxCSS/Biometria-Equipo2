/*
 * Nombre: BiometricHelper.java
 * Descripción: Protege una credencial con el almacén y la biometría de Android.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Protege una credencial con el almacén y la biometría de Android.
 */
package com.example.ozora.senda.auth;

import android.content.Context;
import android.content.SharedPreferences;
import android.security.keystore.KeyGenParameterSpec;
import android.security.keystore.KeyProperties;
import android.util.Base64;
import androidx.annotation.NonNull;
import androidx.biometric.BiometricManager;
import androidx.biometric.BiometricPrompt;
import androidx.core.content.ContextCompat;
import androidx.fragment.app.FragmentActivity;
import java.nio.charset.StandardCharsets;
import java.security.KeyStore;
import javax.crypto.Cipher;
import javax.crypto.KeyGenerator;
import javax.crypto.spec.GCMParameterSpec;

/** La biometría desbloquea la credencial local; el servidor valida la sesión. */
public final class BiometricHelper {
    private static final String ALIAS = "senda.sesion.v2";
    private final FragmentActivity activity;
    private final SharedPreferences prefs;
    private final BiometricPrompt prompt;
    private Resultado pendiente;
    private String tokenPendiente;
    private byte[] datosPendientes;
    public interface Resultado {
/** --------------------
 * Diseño lógico: String token --> aceptar() --> Ninguna (sin retorno).
 * Entrada: String token.
 * Salida: Ninguna (sin retorno).
 * Descripción: Entrega al consumidor la credencial recuperada tras autenticación biométrica correcta.
 * -------------------- */
void aceptar(String token);
/** --------------------
 * Diseño lógico: String mensaje --> error() --> Ninguna (sin retorno).
 * Entrada: String mensaje.
 * Salida: Ninguna (sin retorno).
 * Descripción: Entrega al consumidor la causa de cancelación o fallo de la autenticación biométrica.
 * -------------------- */
void error(String mensaje); }


    /** --------------------
     * Diseño lógico: FragmentActivity activity --> BiometricHelper() --> BiometricHelper.
     * Entrada: FragmentActivity activity.
     * Salida: BiometricHelper.
     * Descripción: Inicializa activity con las dependencias y valores recibidos.
     * -------------------- */
    public BiometricHelper(FragmentActivity activity) {
        this.activity = activity;
        prefs = activity.getSharedPreferences("acceso", Context.MODE_PRIVATE);
        prompt = new BiometricPrompt(activity, ContextCompat.getMainExecutor(activity),
                new BiometricPrompt.AuthenticationCallback() {

            /** --------------------
             * Diseño lógico: @NonNull BiometricPrompt.AuthenticationResult r --> onAuthenticationSucceeded() --> Ninguna (sin retorno).
             * Entrada: @NonNull BiometricPrompt.AuthenticationResult r.
             * Salida: Ninguna (sin retorno).
             * Descripción: Continúa la operación criptográfica con el objeto autenticado por Android.
             * -------------------- */
            @Override public void onAuthenticationSucceeded(@NonNull BiometricPrompt.AuthenticationResult r) {
                completar(r);
            }

            /** --------------------
             * Diseño lógico: int code, @NonNull CharSequence msg --> onAuthenticationError() --> Ninguna (sin retorno).
             * Entrada: int code, @NonNull CharSequence msg.
             * Salida: Ninguna (sin retorno).
             * Descripción: Finaliza la espera biométrica y presenta el error o cancelación recibido.
             * -------------------- */
            @Override public void onAuthenticationError(int code, @NonNull CharSequence msg) {
                fallar(msg.toString());
            }
        });
        // Las credenciales RSA anteriores requieren volver a activar el acceso.
        if (prefs.contains("cifrado") && prefs.getInt("version", 0) != 2) borrar();
    }

    /** --------------------
     * Diseño lógico: ninguna --> activo() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Devuelve prefs.getInt("version", 0) == 2 && prefs.contains("cifrado") && prefs.contains("iv") calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public boolean activo() {
        return prefs.getInt("version", 0) == 2 && prefs.contains("cifrado") && prefs.contains("iv");
    }

    /** --------------------
     * Diseño lógico: ninguna --> disponible() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Devuelve BiometricManager.from(activity).canAuthenticate(BiometricManager.Authenticators.BIOMETRIC_STRONG) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public boolean disponible() {
        return BiometricManager.from(activity).canAuthenticate(BiometricManager.Authenticators.BIOMETRIC_STRONG)
                == BiometricManager.BIOMETRIC_SUCCESS;
    }

    /** --------------------
     * Diseño lógico: ninguna --> enCurso() --> boolean.
     * Entrada: ninguna.
     * Salida: boolean.
     * Descripción: Devuelve pendiente != null calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public boolean enCurso() { return pendiente != null; }

    /** --------------------
     * Diseño lógico: ninguna --> almacen() --> KeyStore.
     * Entrada: ninguna.
     * Salida: KeyStore.
     * Descripción: Devuelve ks calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private KeyStore almacen() throws Exception {
        KeyStore ks = KeyStore.getInstance("AndroidKeyStore"); ks.load(null); return ks;
    }

    /** --------------------
     * Diseño lógico: ninguna --> borrar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Elimina la sesión guardada en sessionStorage.
     * -------------------- */
    public void borrar() {
        cancelar();
        prefs.edit().clear().commit();
        try {
            KeyStore ks = almacen();
            ks.deleteEntry(ALIAS);
            ks.deleteEntry("senda.sesion.v1");
        } catch (Exception ignored) { }
    }

    /** --------------------
     * Diseño lógico: ninguna --> cancelar() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cancela el diálogo de autenticación y limpia la operación biométrica pendiente.
     * -------------------- */
    public void cancelar() {
        pendiente = null; tokenPendiente = null; datosPendientes = null;
        prompt.cancelAuthentication();
    }
    /** La activación solo se guarda después de confirmar una operación con la clave. */

    /** --------------------
     * Diseño lógico: String token, Resultado resultado --> activar() --> Ninguna (sin retorno).
     * Entrada: String token, Resultado resultado.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cifra y guarda la credencial con una clave que requiere autenticación biométrica.
     * -------------------- */
    public void activar(String token, Resultado resultado) {
        if (enCurso()) return;
        if (!disponible()) {
            resultado.error("Configura una huella o biometría compatible en los ajustes de Android."); return;
        }
        try {
            KeyGenerator gen = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore");
            gen.init(new KeyGenParameterSpec.Builder(ALIAS,
                    KeyProperties.PURPOSE_ENCRYPT | KeyProperties.PURPOSE_DECRYPT)
                    .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
                    .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
                    .setUserAuthenticationRequired(true)
                    .setInvalidatedByBiometricEnrollment(true).build());
            Cipher cipher = Cipher.getInstance("AES/GCM/NoPadding");
            cipher.init(Cipher.ENCRYPT_MODE, gen.generateKey());
            pendiente = resultado;
            tokenPendiente = token;
            mostrar(cipher, "Activar acceso biométrico");
        } catch (Exception e) {
            if (pendiente == null) resultado.error("Android no pudo proteger la credencial. Usa tu contraseña.");
            else fallar("Android no pudo proteger la credencial. Usa tu contraseña.");
        }
    }

    /** --------------------
     * Diseño lógico: Resultado resultado --> abrir() --> Ninguna (sin retorno).
     * Entrada: Resultado resultado.
     * Salida: Ninguna (sin retorno).
     * Descripción: Solicita autenticación para descifrar la credencial guardada de la cuenta.
     * -------------------- */
    public void abrir(Resultado resultado) {
        if (enCurso()) return;
        if (!activo()) {
            resultado.error("Entra con tu contraseña y activa la biometría en Ajustes."); return;
        }
        if (!disponible()) { resultado.error("Biometría no disponible. Usa tu contraseña."); return; }
        try {
            Cipher cipher = Cipher.getInstance("AES/GCM/NoPadding");
            cipher.init(Cipher.DECRYPT_MODE, almacen().getKey(ALIAS, null),
                    new GCMParameterSpec(128, Base64.decode(prefs.getString("iv", ""), Base64.NO_WRAP)));
            datosPendientes = Base64.decode(prefs.getString("cifrado", ""), Base64.NO_WRAP);
            pendiente = resultado;
            mostrar(cipher, "Accede a SENDA");
        } catch (Exception e) {
            borrar();
            resultado.error("Accede con tu contraseña y vuelve a activar la biometría.");
        }
    }

    /** --------------------
     * Diseño lógico: Cipher cipher, String titulo --> mostrar() --> Ninguna (sin retorno).
     * Entrada: Cipher cipher, String titulo.
     * Salida: Ninguna (sin retorno).
     * Descripción: Configura y muestra BiometricPrompt con la operación criptográfica solicitada.
     * -------------------- */
    private void mostrar(Cipher cipher, String titulo) {
        BiometricPrompt.PromptInfo info = new BiometricPrompt.PromptInfo.Builder()
                .setTitle(titulo)
                .setSubtitle("Confirma tu identidad con la biometría de este móvil")
                .setAllowedAuthenticators(BiometricManager.Authenticators.BIOMETRIC_STRONG)
                .setNegativeButtonText("Usar contraseña")
                .build();
        prompt.authenticate(info, new BiometricPrompt.CryptoObject(cipher));
    }

    /** --------------------
     * Diseño lógico: BiometricPrompt.AuthenticationResult result --> completar() --> Ninguna (sin retorno).
     * Entrada: BiometricPrompt.AuthenticationResult result.
     * Salida: Ninguna (sin retorno).
     * Descripción: Consume el resultado criptográfico para guardar o recuperar la credencial y avisa al oyente.
     * -------------------- */
    private void completar(BiometricPrompt.AuthenticationResult result) {
        if (pendiente == null) return;
        Resultado callback = pendiente;
        String token;
        try {
            BiometricPrompt.CryptoObject crypto = result.getCryptoObject();
            if (crypto == null || crypto.getCipher() == null) throw new java.security.GeneralSecurityException();
            Cipher cipher = crypto.getCipher();
            token = tokenPendiente;
            if (token != null) {
                byte[] cifrado = cipher.doFinal(token.getBytes(StandardCharsets.UTF_8));
                if (!prefs.edit().putInt("version", 2)
                        .putString("cifrado", Base64.encodeToString(cifrado, Base64.NO_WRAP))
                        .putString("iv", Base64.encodeToString(cipher.getIV(), Base64.NO_WRAP)).commit())
                    throw new java.io.IOException();
            } else {
                token = new String(cipher.doFinal(datosPendientes), StandardCharsets.UTF_8);
            }
        } catch (Exception e) {
            borrar();
            callback.error("Credencial no disponible. Usa tu contraseña y vuelve a activar la biometría.");
            return;
        }
        pendiente = null; tokenPendiente = null; datosPendientes = null;
        callback.aceptar(token);
    }

    /** --------------------
     * Diseño lógico: String mensaje --> fallar() --> Ninguna (sin retorno).
     * Entrada: String mensaje.
     * Salida: Ninguna (sin retorno).
     * Descripción: Limpia el estado de operación y notifica el error sin devolver una credencial válida.
     * -------------------- */
    private void fallar(String mensaje) {
        Resultado callback = pendiente;
        pendiente = null; tokenPendiente = null; datosPendientes = null;
        if (callback != null) callback.error(mensaje);
    }
}
