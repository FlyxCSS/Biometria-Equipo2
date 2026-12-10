/*
 * Nombre: LogicaFake.java
 * Descripción: Expone operaciones del negocio y encapsula su invocación remota.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Expone operaciones del negocio y encapsula su invocación remota.
 */
package com.example.ozora.senda.network;

import android.content.Context;
import com.example.ozora.senda.model.MedicionAmbiental;
import com.example.ozora.senda.model.MedicionTemperatura;
import org.json.JSONObject;
import java.io.IOException;
import java.util.LinkedHashMap;
import java.util.Map;

/**
 * Proxy Android de LogicaNegocio.php. Cada operación construye la petición de
 * ServidorRest.php y devuelve sus datos o propaga el error del transporte.
 * Ejecutar fuera del hilo de interfaz, como hacen login y la cola de envío.
 */
public final class LogicaFake {
    private final ApiClient transporte;


    /** --------------------
     * Diseño lógico: Context contexto --> LogicaFake() --> LogicaFake.
     * Entrada: Context contexto.
     * Salida: LogicaFake.
     * Descripción: Construye la instancia con las dependencias recibidas y prepara su estado inicial.
     * -------------------- */
    public LogicaFake(Context contexto) {
        this(new ApiClient(contexto));
    }


    /** --------------------
     * Diseño lógico: ApiClient transporte --> LogicaFake() --> LogicaFake.
     * Entrada: ApiClient transporte.
     * Salida: LogicaFake.
     * Descripción: Inicializa transporte con las dependencias y valores recibidos.
     * -------------------- */
    LogicaFake(ApiClient transporte) {
        this.transporte = transporte;
    }


    /** --------------------
     * Diseño lógico: JSONObject datos --> iniciarSesion() --> JSONObject.
     * Entrada: JSONObject datos.
     * Salida: JSONObject.
     * Descripción: Devuelve transporte.pedir("POST", "/sesiones", null, datos) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public JSONObject iniciarSesion(JSONObject datos) throws Exception {
        return transporte.pedir("POST", "/sesiones", null, datos);
    }


    /** --------------------
     * Diseño lógico: String token, String pregunta, org.json.JSONArray historial --> preguntarAsistente() --> JSONObject.
     * Entrada: String token, String pregunta, org.json.JSONArray historial.
     * Salida: JSONObject.
     * Descripción: Pregunta al asistente ambiental con los permisos de la sesión.
     * -------------------- */
    public JSONObject preguntarAsistente(String token, String pregunta, org.json.JSONArray historial) throws Exception {
        // Respuesta: { respuesta, modo, fuentes[] }. Puede tardar si consulta varias fuentes.
        return transporte.pedir("POST", "/asistente", token,
                new JSONObject().put("pregunta", pregunta).put("historial", historial), 60000);
    }


    /** --------------------
     * Diseño lógico: String token --> consultarSesion() --> JSONObject.
     * Entrada: String token.
     * Salida: JSONObject.
     * Descripción: Invoca /sesiones/actual mediante el transporte autenticado y devuelve la respuesta o propaga su error.
     * -------------------- */
    public JSONObject consultarSesion(String token) throws Exception {
        return transporte.pedir("GET", "/sesiones/actual", token, null);
    }


    /** --------------------
     * Diseño lógico: String token --> cerrarSesion() --> JSONObject.
     * Entrada: String token.
     * Salida: JSONObject.
     * Descripción: Invoca /sesiones/actual mediante el transporte autenticado y devuelve la respuesta o propaga su error.
     * -------------------- */
    public JSONObject cerrarSesion(String token) throws Exception {
        return transporte.pedir("DELETE", "/sesiones/actual", token, null);
    }


    /** --------------------
     * Diseño lógico: String token, String foto --> actualizarFotoPerfil() --> JSONObject.
     * Entrada: String token, String foto.
     * Salida: JSONObject.
     * Descripción: Invoca /usuarios/actual/foto mediante el transporte autenticado y devuelve la respuesta o propaga su error.
     * -------------------- */
    public JSONObject actualizarFotoPerfil(String token, String foto) throws Exception {
        return transporte.pedir("POST", "/usuarios/actual/foto", token,
                new JSONObject().put("foto_perfil", foto == null ? JSONObject.NULL : foto));
    }


    /** --------------------
     * Diseño lógico: String token, String identificador --> vincularLlavero() --> JSONObject.
     * Entrada: String token, String identificador.
     * Salida: JSONObject.
     * Descripción: Invoca /llaveros/actual mediante el transporte autenticado y devuelve la respuesta o propaga su error.
     * -------------------- */
    public JSONObject vincularLlavero(String token, String identificador) throws Exception {
        return transporte.pedir("POST", "/llaveros/actual", token,
                new JSONObject().put("nombre_micro", identificador));
    }


    /** --------------------
     * Diseño lógico: String token --> desvincularLlavero() --> JSONObject.
     * Entrada: String token.
     * Salida: JSONObject.
     * Descripción: Invoca /llaveros/actual mediante el transporte autenticado y devuelve la respuesta o propaga su error.
     * -------------------- */
    public JSONObject desvincularLlavero(String token) throws Exception {
        return transporte.pedir("DELETE", "/llaveros/actual", token, null);
    }


    /** --------------------
     * Diseño lógico: String token, MedicionAmbiental medicion --> guardarMedicion() --> JSONObject.
     * Entrada: String token, MedicionAmbiental medicion.
     * Salida: JSONObject.
     * Descripción: Convierte la lectura de ozono al contrato remoto y exige la confirmación de guardado.
     * -------------------- */
    public JSONObject guardarMedicion(String token, MedicionAmbiental medicion) throws Exception {
        return guardarDatos(token, datosMedicion(medicion));
    }


    /** --------------------
     * Diseño lógico: String token, MedicionTemperatura medicion --> guardarTemperatura() --> JSONObject.
     * Entrada: String token, MedicionTemperatura medicion.
     * Salida: JSONObject.
     * Descripción: Convierte las centésimas de temperatura a grados con GPS y exige confirmación remota.
     * -------------------- */
    public JSONObject guardarTemperatura(String token, MedicionTemperatura medicion) throws Exception {
        return guardarDatos(token, datosTemperatura(medicion));
    }


    /** --------------------
     * Diseño lógico: String token, Map<String,Object> datos --> guardarDatos() --> JSONObject.
     * Entrada: String token, Map<String,Object> datos.
     * Salida: JSONObject.
     * Descripción: Devuelve respuesta calculado a partir del estado y parámetros actuales.
     * -------------------- */
    private JSONObject guardarDatos(String token, Map<String,Object> datos) throws Exception {
        JSONObject respuesta = transporte.pedir("POST", "/mediciones", token, new JSONObject(datos));
        if (!Boolean.TRUE.equals(respuesta.opt("guardada"))) {
            throw new IOException("El servidor no ha confirmado el guardado de la medición.");
        }
        return respuesta;
    }


    /** --------------------
     * Diseño lógico: MedicionTemperatura m --> datosTemperatura() --> Map<String,Object>.
     * Entrada: MedicionTemperatura m.
     * Salida: Map<String,Object>.
     * Descripción: Devuelve datos calculado a partir del estado y parámetros actuales.
     * -------------------- */
    static Map<String,Object> datosTemperatura(MedicionTemperatura m) {
        if (m == null || m.idLlavero == null || m.fechaIso8601 == null
                || m.centesimas < -4000 || m.centesimas > 5000
                || !Double.isFinite(m.latitud) || !Double.isFinite(m.longitud)
                || Math.abs(m.latitud) > 90 || Math.abs(m.longitud) > 180)
            throw new IllegalArgumentException("Temperatura inválida para enviar.");
        Map<String,Object> datos = new LinkedHashMap<>();
        datos.put("nombre_micro", m.idLlavero);
        datos.put("tipo", "TEMPERATURA");
        datos.put("valor", m.centesimas / 100.0);
        datos.put("unidad", "C");
        datos.put("latitud", m.latitud);
        datos.put("longitud", m.longitud);
        datos.put("fecha_hora", m.fechaIso8601);
        datos.put("simulada", false);
        return datos;
    }


    /** --------------------
     * Diseño lógico: String token, JSONObject datos --> cambiarContrasena() --> JSONObject.
     * Entrada: String token, JSONObject datos.
     * Salida: JSONObject.
     * Descripción: Invoca /usuarios/actual/contrasena mediante el transporte autenticado y devuelve la respuesta o propaga su error.
     * -------------------- */
    public JSONObject cambiarContrasena(String token, JSONObject datos) throws Exception {
        return transporte.pedir("POST", "/usuarios/actual/contrasena", token, datos);
    }


    /** --------------------
     * Diseño lógico: String token, String cursor --> historialMediciones() --> JSONObject.
     * Entrada: String token, String cursor.
     * Salida: JSONObject.
     * Descripción: Consulta el historial autenticado utilizando el cursor y tipo indicados, o el tipo por defecto.
     * -------------------- */
    public JSONObject historialMediciones(String token, String cursor) throws Exception {
        return historialMediciones(token, cursor, null);
    }

    /** --------------------
     * Diseño lógico: String token, String cursor, String tipo --> historialMediciones() --> JSONObject.
     * Entrada: String token, String cursor, String tipo.
     * Salida: JSONObject.
     * Descripción: Consulta el historial autenticado utilizando el cursor y tipo indicados, o el tipo por defecto.
     * -------------------- */
    public JSONObject historialMediciones(String token, String cursor, String tipo) throws Exception {
        StringBuilder ruta = new StringBuilder("/usuarios/actual/mediciones");
        char separador = '?';
        if (tipo != null) { ruta.append(separador).append("tipo=").append(tipo); separador = '&'; }
        if (cursor != null) ruta.append(separador).append("cursor=").append(java.net.URLEncoder.encode(cursor, "UTF-8"));
        return transporte.pedir("GET", ruta.toString(), token, null);
    }


    /** --------------------
     * Diseño lógico: JSONObject datos --> solicitarRecuperacion() --> JSONObject.
     * Entrada: JSONObject datos.
     * Salida: JSONObject.
     * Descripción: Devuelve transporte.pedir("POST", "/recuperaciones", null, datos) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public JSONObject solicitarRecuperacion(JSONObject datos) throws Exception {
        return transporte.pedir("POST", "/recuperaciones", null, datos);
    }


    /** --------------------
     * Diseño lógico: JSONObject datos --> restablecerContrasena() --> JSONObject.
     * Entrada: JSONObject datos.
     * Salida: JSONObject.
     * Descripción: Devuelve transporte.pedir("POST", "/recuperaciones/confirmacion", null, datos) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    public JSONObject restablecerContrasena(JSONObject datos) throws Exception {
        return transporte.pedir("POST", "/recuperaciones/confirmacion", null, datos);
    }



    /** --------------------
     * Diseño lógico: MedicionAmbiental m --> datosMedicion() --> Map<String,Object>.
     * Entrada: MedicionAmbiental m.
     * Salida: Map<String,Object>.
     * Descripción: Conserva ppb, fecha UTC y coordenadas; el servidor comprueba la asignación.
     * -------------------- */
    static Map<String,Object> datosMedicion(MedicionAmbiental m) {
        if (m == null || m.idLlavero == null || m.fechaIso8601 == null
                || m.valorPpb < 0 || m.valorPpb > 65535
                || !Double.isFinite(m.latitud) || !Double.isFinite(m.longitud)
                || Math.abs(m.latitud) > 90 || Math.abs(m.longitud) > 180)
            throw new IllegalArgumentException("Medición inválida para enviar.");
        Map<String,Object> datos = new LinkedHashMap<>();
        datos.put("nombre_micro", m.idLlavero);
        datos.put("tipo", "O3");
        datos.put("valor", m.valorPpb);
        datos.put("unidad", "ppb");
        datos.put("latitud", m.latitud);
        datos.put("longitud", m.longitud);
        datos.put("fecha_hora", m.fechaIso8601);
        datos.put("simulada", false);
        return datos;
    }
    /** --------------------
     * Diseño lógico: String token, JSONObject datos --> guardarRecorrido() --> JSONObject.
     * Entrada: String token, JSONObject datos.
     * Salida: JSONObject.
     * Descripción: Confirmación del negocio real; ejecutar fuera del hilo de interfaz.
     * -------------------- */
    public JSONObject guardarRecorrido(String token, JSONObject datos) throws Exception {
        return transporte.pedir("POST", "/recorridos", token, datos);
    }
}
