/*
 * Nombre: RecoveryViewModel.java
 * Descripción: Mantiene el paso, espera y mensajes de recuperación durante cambios de configuración y ejecuta la red fuera de la interfaz.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de RecoveryViewModel con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
package com.example.ozora.senda.auth;

import android.app.Application;
import androidx.lifecycle.AndroidViewModel;
import androidx.lifecycle.LiveData;
import androidx.lifecycle.MutableLiveData;
import com.example.ozora.senda.R;
import com.example.ozora.senda.network.ApiClient;
import com.example.ozora.senda.network.LogicaFake;
import org.json.JSONObject;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/** Conserva el estado de la petición al girar la pantalla sin guardar secretos en Bundle. */
public final class RecoveryViewModel extends AndroidViewModel {
    enum Step { EMAIL, LINK, DONE }
    static final class State {
        final Step step;
        final boolean busy;
        final String message;

        /** --------------------
         * Diseño lógico: Step step, boolean busy, String message --> State() --> State.
         * Entrada: Step step, boolean busy, String message.
         * Salida: State.
         * Descripción: Inicializa step, busy, message con las dependencias y valores recibidos.
         * -------------------- */
        State(Step step, boolean busy, String message) {
            this.step = step; this.busy = busy; this.message = message;
        }
    }
    final MutableLiveData<State> state = new MutableLiveData<>(new State(Step.EMAIL, false, ""));
    private final ExecutorService network = Executors.newSingleThreadExecutor();

    /** --------------------
     * Diseño lógico: Application application --> RecoveryViewModel() --> RecoveryViewModel.
     * Entrada: Application application.
     * Salida: RecoveryViewModel.
     * Descripción: Construye la instancia con las dependencias recibidas y prepara su estado inicial.
     * -------------------- */
    public RecoveryViewModel(Application application) { super(application); }

    /** --------------------
     * Diseño lógico: ninguna --> observe() --> LiveData<State>.
     * Entrada: ninguna.
     * Salida: LiveData<State>.
     * Descripción: Expone el estado observable de recuperación sin iniciar una petición.
     * -------------------- */
    LiveData<State> observe() { return state; }

    /** --------------------
     * Diseño lógico: ninguna --> showLink() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cambia al paso de enlace cuando no hay una operación en curso.
     * -------------------- */
    void showLink() { if (!state.getValue().busy) state.setValue(new State(Step.LINK, false, "")); }

    /** --------------------
     * Diseño lógico: ninguna --> showEmail() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cambia al paso de solicitud por correo cuando no hay una operación en curso.
     * -------------------- */
    void showEmail() { if (!state.getValue().busy) state.setValue(new State(Step.EMAIL, false, "")); }

    /** --------------------
     * Diseño lógico: String email --> request() --> Ninguna (sin retorno).
     * Entrada: String email.
     * Salida: Ninguna (sin retorno).
     * Descripción: Solicita el enlace de recuperación fuera del hilo principal y publica espera o error.
     * -------------------- */
    void request(String email) {
        if (state.getValue().busy) return;
        state.setValue(new State(Step.EMAIL, true, getApplication().getString(R.string.auth_sending)));
        network.execute(() -> {
            try {
                new LogicaFake(getApplication()).solicitarRecuperacion(
                        new JSONObject().put("correo", email));
                state.postValue(new State(Step.LINK, false,
                        getApplication().getString(R.string.auth_recovery_received)));
            } catch (Exception error) {
                state.postValue(new State(Step.EMAIL, false, error instanceof ApiClient.Error
                        ? error.getMessage() : getApplication().getString(R.string.auth_recovery_error)));
            }
        });
    }

    /** --------------------
     * Diseño lógico: String token, String password --> reset() --> Ninguna (sin retorno).
     * Entrada: String token, String password.
     * Salida: Ninguna (sin retorno).
     * Descripción: Consume el token con la nueva contraseña y publica el resultado del restablecimiento.
     * -------------------- */
    void reset(String token, String password) {
        if (state.getValue().busy) return;
        state.setValue(new State(Step.LINK, true, "Actualizando contraseña…"));
        network.execute(() -> {
            try {
                new LogicaFake(getApplication()).restablecerContrasena(
                        new JSONObject().put("token", token).put("contrasena_nueva", password));
                state.postValue(new State(Step.DONE, false, ""));
            } catch (Exception error) {
                state.postValue(new State(Step.LINK, false, error instanceof ApiClient.Error
                        ? error.getMessage() : getApplication().getString(R.string.recovery_reset_error)));
            }
        });
    }

    /** --------------------
     * Diseño lógico: ninguna --> onCleared() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Cierra el ejecutor de red al destruirse el modelo de la pantalla.
     * -------------------- */
    @Override protected void onCleared() { network.shutdown(); }
}
