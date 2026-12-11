/*
 * Nombre: AccountActivity.java
 * Descripción: Edita datos locales y sincroniza la fotografía de la cuenta.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Edita datos locales y sincroniza la fotografía de la cuenta.
 */
package com.example.ozora.senda.ui;

import android.content.Intent;
import android.content.SharedPreferences;
import android.net.Uri;
import android.os.Bundle;
import android.text.InputType;
import android.widget.EditText;
import android.widget.ImageView;
import android.widget.TextView;
import android.widget.Button;
import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import com.example.ozora.senda.R;
import com.example.ozora.senda.auth.BiometricHelper;
import com.example.ozora.senda.auth.Login;
import com.example.ozora.senda.auth.SessionManager;
import com.example.ozora.senda.network.ApiClient;
import com.example.ozora.senda.network.LogicaFake;
import java.nio.charset.StandardCharsets;

/** La foto se sincroniza con la cuenta; nombre visible y teléfono se conservan localmente. */
public final class AccountActivity extends FieldScreen {
    private SessionManager session;
    private SharedPreferences prefs;
    private String photo;
    private boolean busy;
    private final ActivityResultLauncher<String[]> picker = registerForActivityResult(
            new ActivityResultContracts.OpenDocument(), this::procesarFoto);
    /** Foto tomada con la cámara del móvil; se guarda en un archivo temporal privado de la app. */
    private Uri cameraUri;
    private final ActivityResultLauncher<Uri> camera = registerForActivityResult(
            new ActivityResultContracts.TakePicture(), ok -> {
                if (Boolean.TRUE.equals(ok) && cameraUri != null) procesarFoto(cameraUri);
            });


    /** --------------------
     * Diseño lógico: ninguna --> abrirCamara() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Prepara la captura de una fotografía y solicita el permiso de cámara cuando es necesario.
     * -------------------- */
    private void abrirCamara() {
        if (busy) return;
        try {
            java.io.File dir = new java.io.File(getCacheDir(), "fotos");
            if (!dir.isDirectory() && !dir.mkdirs()) throw new java.io.IOException();
            java.io.File file = new java.io.File(dir, "perfil.jpg");
            cameraUri = androidx.core.content.FileProvider.getUriForFile(this, getPackageName() + ".fotos", file);
            camera.launch(cameraUri);
        } catch (Exception error) {
            ((TextView) findViewById(R.id.profile_feedback)).setText("No se pudo abrir la cámara. Elige una foto de la galería.");
            picker.launch(new String[]{"image/*"});
        }
    }


    /** --------------------
     * Diseño lógico: ninguna --> elegirFoto() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Abre el selector de imágenes para usar una fotografía existente como perfil.
     * -------------------- */
    private void elegirFoto() {
        if (busy) return;
        new android.app.AlertDialog.Builder(this).setTitle("Cambiar foto")
                .setItems(new String[]{"Hacer una foto", "Elegir de la galería"}, (d, which) -> {
                    if (which == 0) abrirCamara(); else picker.launch(new String[]{"image/*"});
                }).show();
    }

    /** Rotación EXIF de las fotos de cámara, para que el avatar no salga girado. */

    /** --------------------
     * Diseño lógico: Uri uri --> rotacion() --> int.
     * Entrada: Uri uri.
     * Salida: int.
     * Descripción: Lee la orientación EXIF de la fotografía para corregir su presentación.
     * -------------------- */
    private int rotacion(Uri uri) {
        try (java.io.InputStream input = getContentResolver().openInputStream(uri)) {
            if (input == null) return 0;
            int o = new android.media.ExifInterface(input).getAttributeInt(
                    android.media.ExifInterface.TAG_ORIENTATION, android.media.ExifInterface.ORIENTATION_NORMAL);
            return o == android.media.ExifInterface.ORIENTATION_ROTATE_90 ? 90
                    : o == android.media.ExifInterface.ORIENTATION_ROTATE_180 ? 180
                    : o == android.media.ExifInterface.ORIENTATION_ROTATE_270 ? 270 : 0;
        } catch (Exception ignored) { return 0; }
    }


    /** --------------------
     * Diseño lógico: Uri uri --> procesarFoto() --> Ninguna (sin retorno).
     * Entrada: Uri uri.
     * Salida: Ninguna (sin retorno).
     * Descripción: Decodifica, orienta y reduce la imagen seleccionada antes de preparar su vista previa.
     * -------------------- */
    private void procesarFoto(Uri uri) {
                if (uri == null || session == null || busy) return;
                busy = true;
                findViewById(R.id.profile_save).setEnabled(false);
                new Thread(() -> {
                    try {
                        android.graphics.BitmapFactory.Options bounds = new android.graphics.BitmapFactory.Options();
                        bounds.inJustDecodeBounds = true;
                        try (java.io.InputStream input = getContentResolver().openInputStream(uri)) {
                            android.graphics.BitmapFactory.decodeStream(input, null, bounds);
                        }
                        if (bounds.outWidth <= 0 || bounds.outHeight <= 0) throw new java.io.IOException();
                        android.graphics.BitmapFactory.Options options = new android.graphics.BitmapFactory.Options();
                        options.inSampleSize = 1;
                        while (Math.max(bounds.outWidth, bounds.outHeight) / options.inSampleSize > 512) {
                            options.inSampleSize = Math.max(1, options.inSampleSize) * 2;
                        }
                        android.graphics.Bitmap bitmap;
                        try (java.io.InputStream input = getContentResolver().openInputStream(uri)) {
                            bitmap = android.graphics.BitmapFactory.decodeStream(input, null, options);
                        }
                        if (bitmap == null) throw new java.io.IOException();
                        int grados = rotacion(uri);
                        if (grados != 0) {
                            android.graphics.Matrix giro = new android.graphics.Matrix();
                            giro.postRotate(grados);
                            android.graphics.Bitmap girada = android.graphics.Bitmap.createBitmap(
                                    bitmap, 0, 0, bitmap.getWidth(), bitmap.getHeight(), giro, true);
                            if (girada != bitmap) bitmap.recycle();
                            bitmap = girada;
                        }
                        java.io.ByteArrayOutputStream output = new java.io.ByteArrayOutputStream();
                        bitmap.compress(android.graphics.Bitmap.CompressFormat.JPEG, 80, output);
                        bitmap.recycle();
                        if (output.size() > 100000) throw new java.io.IOException();
                        String encoded = "data:image/jpeg;base64," + android.util.Base64.encodeToString(
                                output.toByteArray(), android.util.Base64.NO_WRAP);
                        runOnUiThread(() -> { if (!isDestroyed() && SessionManager.current() == session) {
                            photo = encoded; showPhoto();
                            ((TextView)findViewById(R.id.profile_feedback)).setText("Guardando la foto en tu cuenta…");
                        } });
                        subirFoto(encoded);
                    } catch (Exception error) {
                        runOnUiThread(() -> { if (!isDestroyed()) {
                            busy = false; findViewById(R.id.profile_save).setEnabled(true);
                            ((TextView)findViewById(R.id.profile_feedback))
                                .setText("No se pudo preparar la foto. Selecciona otra imagen.");
                        } });
                    }
                }, "senda-foto").start();
    }
    /** Sube la foto al servidor (USUARIOS.foto_perfil) en cuanto se elige; solo se da por guardada si responde OK. */

    /** --------------------
     * Diseño lógico: String encoded --> subirFoto() --> Ninguna (sin retorno).
     * Entrada: String encoded.
     * Salida: Ninguna (sin retorno).
     * Descripción: Envía la fotografía preparada al perfil remoto y muestra el resultado de la operación.
     * -------------------- */
    private void subirFoto(String encoded) {
        try {
            org.json.JSONObject respuesta = new LogicaFake(this).actualizarFotoPerfil(session.token, encoded);
            boolean coincide = encoded.equals(respuesta.optString("foto_perfil", null));
            android.util.Log.i("SendaPerfil", "Foto subida: " + (encoded.length() / 1024) + " KB, confirmada=" + coincide);
            runOnUiThread(() -> {
                busy = false;
                if (isDestroyed()) return;
                findViewById(R.id.profile_save).setEnabled(true);
                if (SessionManager.current() != session) return;
                prefs.edit().putString("profile_photo", encoded).apply();
                ((TextView)findViewById(R.id.profile_feedback)).setText(coincide
                        ? "Foto guardada en tu cuenta." : "Foto enviada; el servidor no la ha devuelto igual.");
            });
        } catch (Exception error) {
            int status = error instanceof ApiClient.Error ? ((ApiClient.Error) error).status : 0;
            android.util.Log.w("SendaPerfil", "No se pudo subir la foto: " + status + " " + error.getMessage());
            runOnUiThread(() -> {
                busy = false;
                if (isDestroyed()) return;
                findViewById(R.id.profile_save).setEnabled(true);
                photo = prefs.getString("profile_photo", null);
                showPhoto();
                ((TextView)findViewById(R.id.profile_feedback)).setText(error instanceof ApiClient.Error
                        ? "No se guardó la foto: " + error.getMessage()
                        : "No se guardó la foto. Comprueba la conexión e inténtalo de nuevo.");
            });
        }
    }


    /** --------------------
     * Diseño lógico: context: androidcontentContext, session: SessionManager --> preferences() --x  * Preferencias <--
     * Descripción: Preferences. Edita datos locales y sincroniza la fotografía de la cuenta
     * -------------------- */
    /** --------------------
     * Diseño lógico: int lapiz, int campo --> editarConLapiz() --> Ninguna (sin retorno).
     * Entrada: int lapiz, int campo.
     * Salida: Ninguna (sin retorno).
     * Descripción: El lápiz pone el cursor al final del campo y abre el teclado.
     * -------------------- */
    private void editarConLapiz(int lapiz, int campo) {
        findViewById(lapiz).setOnClickListener(v -> {
            EditText field = findViewById(campo);
            field.requestFocus();
            field.setSelection(field.length());
            ((android.view.inputmethod.InputMethodManager) getSystemService(INPUT_METHOD_SERVICE))
                    .showSoftInput(field, android.view.inputmethod.InputMethodManager.SHOW_IMPLICIT);
        });
    }

    /** --------------------
     * Diseño lógico: android.content.Context context, SessionManager session --> preferences() --> SharedPreferences.
     * Entrada: android.content.Context context, SessionManager session.
     * Salida: SharedPreferences.
     * Descripción: Abre las preferencias locales separadas por trabajador y parque.
     * -------------------- */
    public static SharedPreferences preferences(android.content.Context context, SessionManager session) {
        return context.getSharedPreferences("campo-" + session.worker.id + "-" + session.worker.parkId,
                MODE_PRIVATE);
    }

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
        prefs = preferences(this, session);
        if (getIntent().getBooleanExtra("security", false)) { security(); return; }
        setContentView(R.layout.activity_account);
        protegerBarras(findViewById(R.id.account_root));
        findViewById(R.id.account_back).setOnClickListener(v -> finish());
        ((TextView)findViewById(R.id.profile_name)).setText(prefs.getString("profile_name", session.worker.name));
        ((TextView)findViewById(R.id.profile_email)).setText(prefs.getString("account_email",
                getString(R.string.account_no_email)));
        ((TextView)findViewById(R.id.profile_phone)).setText(prefs.getString("profile_phone", ""));
        ((TextView)findViewById(R.id.profile_park)).setText(getString(R.string.home_park, session.worker.parkId));
        photo = state != null ? state.getString("photo") : prefs.getString("profile_photo", null);
        showPhoto();
        findViewById(R.id.profile_change_photo).setOnClickListener(v -> elegirFoto());
        findViewById(R.id.profile_camera).setOnClickListener(v -> abrirCamara());
        editarConLapiz(R.id.profile_name_edit, R.id.profile_name);
        editarConLapiz(R.id.profile_phone_edit, R.id.profile_phone);
        findViewById(R.id.profile_remove_photo).setOnClickListener(v -> {
            if (busy) return;
            new android.app.AlertDialog.Builder(this)
                    .setMessage("¿Estás seguro de que quieres eliminar la foto de perfil?")
                    .setNegativeButton("Cancelar", null)
                    .setPositiveButton("Eliminar", (dialog, which) -> {
                        if (!busy && SessionManager.current() == session) { photo = null; showPhoto(); }
                    }).show();
        });
        findViewById(R.id.profile_save).setOnClickListener(v -> {
            if (busy) return;
            new android.app.AlertDialog.Builder(this)
                    .setMessage("¿Estás seguro de que quieres guardar los cambios?")
                    .setNegativeButton("Cancelar", null)
                    .setPositiveButton("Guardar", (dialog, which) -> save()).show();
        });
    }

    /** --------------------
     * Diseño lógico: ninguna --> onStart() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Reanuda las escuchas o refrescos que deben ejecutarse mientras la pantalla está visible.
     * -------------------- */
    @Override protected void onStart() {
        super.onStart();
        if (session == null || SessionManager.current() != session) finish();
    }

    /** --------------------
     * Diseño lógico: Bundle state --> onSaveInstanceState() --> Ninguna (sin retorno).
     * Entrada: Bundle state.
     * Salida: Ninguna (sin retorno).
     * Descripción: Guarda los campos de estado de esta pantalla para recuperarlos tras una recreación.
     * -------------------- */
    @Override protected void onSaveInstanceState(Bundle state) {
        super.onSaveInstanceState(state);
        state.putString("photo", photo);
    }

    /** --------------------
     * Diseño lógico: ninguna --> showPhoto() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Carga la fotografía de perfil recibida o muestra la alternativa sin imagen.
     * -------------------- */
    private void showPhoto() {
        ImageView view = findViewById(R.id.profile_photo);
        mostrarFoto(view, photo);
        TextView eliminar = findViewById(R.id.profile_remove_photo);
        boolean tieneFoto = photo != null && !photo.isEmpty();
        eliminar.setEnabled(tieneFoto);
        eliminar.setVisibility(tieneFoto ? android.view.View.VISIBLE : android.view.View.GONE);
        TextView initials = findViewById(R.id.profile_initials);
        initials.setVisibility(tieneFoto ? android.view.View.GONE : android.view.View.VISIBLE);
        StringBuilder letters = new StringBuilder();
        for (String part : prefs.getString("profile_name", session.worker.name).trim().split("\\s+"))
            if (!part.isEmpty() && letters.length() < 2) letters.appendCodePoint(Character.toUpperCase(part.codePointAt(0)));
        initials.setText(letters);
    }


    /** --------------------
     * Diseño lógico: ImageView view, String foto --> mostrarFoto() --> Ninguna (sin retorno).
     * Entrada: ImageView view, String foto.
     * Salida: Ninguna (sin retorno).
     * Descripción: Actualiza la imagen visible de la cuenta con la fotografía preparada.
     * -------------------- */
    public static void mostrarFoto(ImageView view, String foto) {
        view.setImageResource(R.drawable.account_avatar);
        if (foto == null) return;
        try {
            if (foto.startsWith("data:image/jpeg;base64,")) {
                byte[] bytes = android.util.Base64.decode(foto.substring(23), android.util.Base64.NO_WRAP);
                view.setImageBitmap(android.graphics.BitmapFactory.decodeByteArray(bytes, 0, bytes.length));
            } else view.setImageURI(Uri.parse(foto));
        } catch (RuntimeException ignored) { view.setImageResource(R.drawable.account_avatar); }
    }

    /** --------------------
     * Diseño lógico: ninguna --> save() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Guarda los ajustes locales de la cuenta y conserva separados los cambios de fotografía remota.
     * -------------------- */
    private void save() {
        if (SessionManager.current() != session) { finish(); return; }
        EditText name = findViewById(R.id.profile_name);
        EditText phone = findViewById(R.id.profile_phone);
        String value = name.getText().toString().trim();
        if (value.isEmpty()) { name.setError("Introduce tu nombre."); name.requestFocus(); return; }
        String number = phone.getText().toString().trim();
        if (!number.isEmpty() && (!number.matches("[+0-9() .-]{6,24}")
                || number.replaceAll("[^0-9]", "").length() < 6)) {
            phone.setError("Introduce un teléfono válido o deja el campo vacío."); phone.requestFocus(); return;
        }
        if (busy) return;
        prefs.edit().putString("profile_name", value).putString("profile_phone", number).apply();
        if (android.text.TextUtils.equals(photo, prefs.getString("profile_photo", null))) {
            finish();
            return;
        }
        busy = true;
        findViewById(R.id.profile_save).setEnabled(false);
        final String seleccionada = photo;
        new Thread(() -> {
            try {
                if (seleccionada != null && !seleccionada.startsWith("data:image/jpeg;base64,"))
                    throw new java.io.IOException("Vuelve a seleccionar la foto para guardarla en tu cuenta.");
                new LogicaFake(this).actualizarFotoPerfil(session.token, seleccionada);
                runOnUiThread(() -> {
                    if (isDestroyed() || SessionManager.current() != session) return;
                    prefs.edit().putString("profile_name", value).putString("profile_phone", number)
                            .putString("profile_photo", seleccionada).apply();
                    busy = false; findViewById(R.id.profile_save).setEnabled(true);
                    finish();
                });
            } catch (Exception error) {
                runOnUiThread(() -> {
                    if (isDestroyed()) return;
                    busy = false; findViewById(R.id.profile_save).setEnabled(true);
                    ((TextView)findViewById(R.id.profile_feedback)).setText(error instanceof ApiClient.Error
                            ? error.getMessage() : "No se pudo guardar el perfil. Selecciona la foto y comprueba la conexión.");
                });
            }
        }, "senda-perfil").start();
    }


    /** --------------------
     * Diseño lógico: ninguna --> security() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Presenta las opciones de contraseña, permisos y seguridad de la cuenta.
     * -------------------- */
    private void security() {
        setContentView(R.layout.activity_security);
        protegerBarras(findViewById(R.id.security_root));
        contenido = findViewById(R.id.security_content);
        findViewById(R.id.security_back).setOnClickListener(v -> finish());
        EditText current = findViewById(R.id.security_current);
        EditText next = findViewById(R.id.security_next);
        EditText confirm = findViewById(R.id.security_confirm);
        ojoContrasena(current); ojoContrasena(next); ojoContrasena(confirm);
        findViewById(R.id.security_submit).setOnClickListener(v -> changePassword(current, next, confirm));
        mensajes();
    }

    /** --------------------
     * Diseño lógico: EditText current, EditText next, EditText confirm --> changePassword() --> Ninguna (sin retorno).
     * Entrada: EditText current, EditText next, EditText confirm.
     * Salida: Ninguna (sin retorno).
     * Descripción: Valida los campos de contraseña y solicita al servidor el cambio autenticado.
     * -------------------- */
    private void changePassword(EditText current, EditText next, EditText confirm) {
        if (busy) return;
        if (SessionManager.current() != session) { finish(); return; }
        String old = current.getText().toString(), value = next.getText().toString();
        int bytes = value.getBytes(StandardCharsets.UTF_8).length;
        if (old.isEmpty()) { current.setError("Introduce la contraseña actual."); return; }
        String problema = com.example.ozora.senda.auth.ReglasContrasena.problema(value, prefs.getString("account_email", ""));
        if (bytes < 12 || bytes > 72 || problema != null) { next.setError(problema); next.requestFocus(); aviso(problema, false); return; }
        if (value.equals(old)) { next.setError("Debe ser distinta de la actual."); next.requestFocus(); return; }
        if (!value.equals(confirm.getText().toString())) { confirm.setError("Las contraseñas no coinciden."); return; }
        busy = true;
        Button submit = contenido.findViewWithTag("submit");
        submit.setEnabled(false);
        mensaje("Guardando contraseña…");
        LogicaFake logica = new LogicaFake(this);
        new Thread(() -> {
            try {
                logica.cambiarContrasena(session.token,
                        new org.json.JSONObject().put("contrasena_actual", old).put("contrasena_nueva", value));
                runOnUiThread(() -> {
                    if (isDestroyed() || isFinishing()) return;
                    if (SessionManager.current() != session) { finish(); return; }
                    new BiometricHelper(this).borrar();
                    SessionManager.clear();
                    current.setText(""); next.setText(""); confirm.setText("");
                    startActivity(new Intent(this, Login.class)
                            .setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK)
                            .putExtra("mensaje", "Contraseña actualizada. Inicia sesión con tu nueva contraseña."));
                    finish();
                });
            } catch (Exception e) {
                runOnUiThread(() -> {
                    if (isDestroyed() || isFinishing()) return;
                    busy = false; submit.setEnabled(true);
                    mensaje(e instanceof ApiClient.Error ? e.getMessage()
                            : "No se pudo confirmar el cambio. Comprueba la conexión. Si se guardó, accede con la nueva contraseña.");
                });
            }
        }, "senda-password").start();
    }
}
