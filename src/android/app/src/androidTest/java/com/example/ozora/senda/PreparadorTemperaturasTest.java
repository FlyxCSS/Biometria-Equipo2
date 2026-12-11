/*
 * Nombre: PreparadorTemperaturasTest.java
 * Descripción: Verifica trama, ubicacion, esperaGpsYConservaLaPosicionDeLaMuestraSinDuplicarla, rechazaGpsAntiguoImprecisoInvalidoYOtroLlavero con fixtures de instrumentación Android.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de PreparadorTemperaturas y comprobación de sus errores y límites.
 */
package com.example.ozora.senda;

import android.location.Location;
import android.os.SystemClock;
import com.example.ozora.senda.bluetooth.IBeaconParser;
import com.example.ozora.senda.integration.PreparadorTemperaturas;
import com.example.ozora.senda.model.MedicionTemperatura;
import org.junit.Test;
import static org.junit.Assert.*;

public class PreparadorTemperaturasTest {

    /** --------------------
     * Diseño lógico: int valor --> trama() --> IBeaconParser.Resultado.
     * Entrada: int valor.
     * Salida: IBeaconParser.Resultado.
     * Descripción: Construye una trama iBeacon de prueba con el tipo, contador y valor solicitados.
     * -------------------- */
    private IBeaconParser.Resultado trama(int valor) {
        byte[] b=new byte[23]; b[0]=2; b[1]=0x15;
        String hex=IBeaconParser.UUID_PROYECTO.replace("-", "");
        for(int i=0;i<16;i++) b[i+2]=(byte)Integer.parseInt(hex.substring(i*2,i*2+2),16);
        b[18]=12; b[19]=45; b[20]=(byte)(valor>>8); b[21]=(byte)valor;
        return IBeaconParser.interpretar(b,"S-001",-70);
    }

    /** --------------------
     * Diseño lógico: ninguna --> ubicacion() --> Location.
     * Entrada: ninguna.
     * Salida: Location.
     * Descripción: Comprueba el escenario «ubicacion» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private Location ubicacion() {
        Location p=new Location("test"); p.setLatitude(39.123456789); p.setLongitude(-0.376312345);
        p.setAccuracy(5); p.setElapsedRealtimeNanos(SystemClock.elapsedRealtimeNanos()); return p;
    }

    /** --------------------
     * Diseño lógico: ninguna --> esperaGpsYConservaLaPosicionDeLaMuestraSinDuplicarla() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «espera gps yconserva la posicion de la muestra sin duplicarla» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void esperaGpsYConservaLaPosicionDeLaMuestraSinDuplicarla() {
        PreparadorTemperaturas preparador=new PreparadorTemperaturas();
        assertNull(preparador.preparar("S-001",trama(2939),null));
        Location gps=ubicacion();
        MedicionTemperatura m=preparador.preparar("S-001",trama(2939),gps);
        assertNotNull(m); assertEquals(2939,m.centesimas);
        assertEquals(gps.getLatitude(),m.latitud,0); assertEquals(gps.getLongitude(),m.longitud,0);
        assertNull(preparador.preparar("S-001",trama(2939),gps));
        preparador.reiniciar();
        assertEquals(-525,preparador.preparar("S-001",trama(-525),gps).centesimas);
    }

    /** --------------------
     * Diseño lógico: ninguna --> rechazaGpsAntiguoImprecisoInvalidoYOtroLlavero() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «rechaza gps antiguo impreciso invalido yotro llavero» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void rechazaGpsAntiguoImprecisoInvalidoYOtroLlavero() {
        PreparadorTemperaturas preparador=new PreparadorTemperaturas();
        Location gps=ubicacion(); gps.setElapsedRealtimeNanos(SystemClock.elapsedRealtimeNanos()-11_000_000_000L);
        assertNull(preparador.preparar("S-001",trama(2939),gps));
        gps=ubicacion(); gps.setAccuracy(101);
        assertNull(preparador.preparar("S-001",trama(2939),gps));
        gps=ubicacion(); gps.setLatitude(Double.NaN);
        assertNull(preparador.preparar("S-001",trama(2939),gps));
        assertNull(preparador.preparar("S-002",trama(2939),ubicacion()));
        assertNull(preparador.preparar("S-001",trama(0x8000),ubicacion()));
        assertNotNull(preparador.preparar("S-001",trama(2939),ubicacion()));
    }
}
