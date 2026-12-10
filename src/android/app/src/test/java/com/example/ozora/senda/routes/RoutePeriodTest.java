/*
 * Nombre: RoutePeriodTest.java
 * Descripción: Verifica time, semanaEmpiezaElLunesYSieteDiasIncluyeHoy, cambioDeHoraMantieneLosDiasDelCalendario con fixtures de la JVM local.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 19/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Casos de regresión de RoutePeriod y comprobación de sus errores y límites.
 */
package com.example.ozora.senda.routes;

import java.util.TimeZone;
import java.text.SimpleDateFormat;
import org.junit.Test;
import static org.junit.Assert.*;

public class RoutePeriodTest {
    private final TimeZone zone=TimeZone.getTimeZone("Europe/Madrid");

    /** --------------------
     * Diseño lógico: String date --> time() --> long.
     * Entrada: String date.
     * Salida: long.
     * Descripción: Comprueba el escenario «time» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    private long time(String date) throws Exception {
        SimpleDateFormat f=new SimpleDateFormat("yyyy-MM-dd HH:mm");
        f.setTimeZone(zone);
        return f.parse(date).getTime();
    }

    /** --------------------
     * Diseño lógico: ninguna --> semanaEmpiezaElLunesYSieteDiasIncluyeHoy() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «semana empieza el lunes ysiete dias incluye hoy» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void semanaEmpiezaElLunesYSieteDiasIncluyeHoy() throws Exception {
        long now=time("2026-11-13 15:30");
        assertArrayEquals(new long[]{time("2026-11-09 00:00"),time("2026-11-16 00:00")},RoutePeriod.THIS_WEEK.bounds(now,zone));
        assertArrayEquals(new long[]{time("2026-11-07 00:00"),time("2026-11-14 00:00")},RoutePeriod.LAST_SEVEN_DAYS.bounds(now,zone));
        assertArrayEquals(new long[]{time("2026-11-12 00:00"),time("2026-11-13 00:00")},RoutePeriod.YESTERDAY.bounds(now,zone));
    }

    /** --------------------
     * Diseño lógico: ninguna --> cambioDeHoraMantieneLosDiasDelCalendario() --> Ninguna (sin retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin retorno).
     * Descripción: Comprueba el escenario «cambio de hora mantiene los dias del calendario» mediante las aserciones y fixtures de esta prueba.
     * -------------------- */
    @Test public void cambioDeHoraMantieneLosDiasDelCalendario() throws Exception {
        long[] today=RoutePeriod.TODAY.bounds(time("2026-10-25 15:00"),zone);
        assertEquals(25*60*60*1000L,today[1]-today[0]);
        assertArrayEquals(new long[]{time("2026-10-25 00:00"),time("2026-10-26 00:00")},today);
        long[] yesterday=RoutePeriod.YESTERDAY.bounds(time("2026-10-26 10:00"),zone);
        assertArrayEquals(today,yesterday);
    }
}
