#!/usr/bin/env node
/*
 * Nombre: servidor.js (medio-ambiente)
 * Descripción: MCP de contexto ambiental: calidad del aire del modelo CAMS y meteorología vía Open-Meteo (sin clave).
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 30/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Da al asistente datos externos para comparar con las mediciones de los llaveros.
 */
'use strict';

const { servirMcp, pedirJson, numero, ErrorHerramienta } = require('../_comun/mcp-stdio.js');

// Parque de prueba (Gandia). Solo se envía una ubicación aproximada a las fuentes externas.
const LAT = 38.9962;
const LON = -0.1660;
const PPB_POR_UGM3 = 0.5; // O3 a 20 °C y 1 atm: 1 ppb ≈ 2,0 µg/m³.

const REFERENCIAS_O3 = {
    ue_umbral_informacion_ugm3_horario: 180,
    ue_umbral_alerta_ugm3_horario: 240,
    ue_valor_objetivo_ugm3_octohorario: 120,
    oms_guia_ugm3_octohorario: 100,
};

const ubicacion = {
    latitud: { type: 'number', minimum: -90, maximum: 90, description: 'Latitud aproximada (por defecto, el parque de Gandia).' },
    longitud: { type: 'number', minimum: -180, maximum: 180, description: 'Longitud aproximada (por defecto, el parque de Gandia).' },
};

/** --------------------
 * Diseño lógico: args --> punto() --> Resultado de la operación descrita; conserva sus errores y valores de ausencia.
 * Entrada: args.
 * Salida: Resultado de la operación descrita; conserva sus errores y valores de ausencia.
 * Descripción: Redondea a 2 decimales (~1 km): las fuentes externas no reciben posiciones exactas.
 * -------------------- */
function punto(args) {
    const lat = numero(args.latitud, -90, 90, LAT, 'latitud');
    const lon = numero(args.longitud, -180, 180, LON, 'longitud');
    return { lat: lat.toFixed(2), lon: lon.toFixed(2) };
}

/** --------------------
 * Diseño lógico: host, parametros --> openMeteo() --> Promesa con el resultado de la operación.
 * Entrada: host, parametros.
 * Salida: Promesa con el resultado de la operación.
 * Descripción: Devuelve cuerpo calculado a partir del estado y parámetros actuales.
 * -------------------- */
async function openMeteo(host, parametros) {
    const url = `https://${host}/v1/${host.startsWith('air') ? 'air-quality' : 'forecast'}?` + new URLSearchParams({ ...parametros, timezone: 'Europe/Madrid' });
    const { ok, cuerpo } = await pedirJson(url, { headers: { Accept: 'application/json' } });
    if (!ok) throw new ErrorHerramienta('Open-Meteo: ' + (cuerpo?.reason || 'petición rechazada'));
    return cuerpo;
}

servirMcp('medio-ambiente', '0.1.0', [
    {
        name: 'calidad_aire_actual',
        description: 'Calidad del aire actual modelizada por CAMS (Copernicus) en un punto: ozono (µg/m³ y ppb aprox.), NO2, PM10, PM2,5 e índice europeo EAQI, con los umbrales de la UE y la OMS para el ozono. Es un modelo, no una estación.',
        inputSchema: { type: 'object', properties: ubicacion, additionalProperties: false },
        /** --------------------
         * Diseño lógico: args --> ejecutar() --> Promesa con el resultado de la operación.
         * Entrada: args.
         * Salida: Promesa con el resultado de la operación.
         * Descripción: Devuelve { calculado a partir del estado y parámetros actuales.
         * -------------------- */
        async ejecutar(args) {
            const { lat, lon } = punto(args);
            const d = await openMeteo('air-quality-api.open-meteo.com', {
                latitude: lat, longitude: lon, current: 'ozone,nitrogen_dioxide,pm10,pm2_5,european_aqi',
            });
            const c = d.current;
            return {
                fuente: 'Open-Meteo Air Quality (modelo CAMS, Copernicus)',
                hora_local: c.time,
                punto: { latitud: d.latitude, longitud: d.longitude },
                ozono_ugm3: c.ozone,
                ozono_ppb_aprox: c.ozone == null ? null : Math.round(c.ozone * PPB_POR_UGM3),
                no2_ugm3: c.nitrogen_dioxide, pm10_ugm3: c.pm10, pm2_5_ugm3: c.pm2_5,
                indice_europeo_eaqi: c.european_aqi,
                referencias_ozono: REFERENCIAS_O3,
            };
        },
    },
    {
        name: 'ozono_por_horas',
        description: 'Serie horaria de ozono del modelo CAMS (µg/m³ y ppb aprox.) para los últimos días y hoy, para comparar con las horas de las lecturas de los llaveros.',
        inputSchema: {
            type: 'object',
            properties: { ...ubicacion, dias_atras: { type: 'integer', minimum: 0, maximum: 3, description: 'Días anteriores a incluir (por defecto 1).' } },
            additionalProperties: false,
        },
        /** --------------------
         * Diseño lógico: args --> ejecutar() --> Promesa con el resultado de la operación.
         * Entrada: args.
         * Salida: Promesa con el resultado de la operación.
         * Descripción: Devuelve { calculado a partir del estado y parámetros actuales.
         * -------------------- */
        async ejecutar(args) {
            const { lat, lon } = punto(args);
            const dias = numero(args.dias_atras, 0, 3, 1, 'dias_atras');
            const d = await openMeteo('air-quality-api.open-meteo.com', {
                latitude: lat, longitude: lon, hourly: 'ozone', past_days: String(Math.trunc(dias)), forecast_days: '1',
            });
            const ahora = Date.now();
            const horas = d.hourly.time
                .map((t, i) => ({ hora_local: t, ozono_ugm3: d.hourly.ozone[i] }))
                // Solo horas ya transcurridas y con dato (la hora viene en local; se pasa a UTC con el desfase de la respuesta).
                .filter((h) => h.ozono_ugm3 != null && Date.parse(h.hora_local + 'Z') - d.utc_offset_seconds * 1000 <= ahora)
                .map((h) => ({ ...h, ozono_ppb_aprox: Math.round(h.ozono_ugm3 * PPB_POR_UGM3) }));
            const valores = horas.map((h) => h.ozono_ugm3);
            return {
                fuente: 'Open-Meteo Air Quality (modelo CAMS, Copernicus)',
                punto: { latitud: d.latitude, longitud: d.longitude },
                maximo_ugm3: valores.length ? Math.max(...valores) : null,
                minimo_ugm3: valores.length ? Math.min(...valores) : null,
                horas,
            };
        },
    },
    {
        name: 'tiempo_actual',
        description: 'Tiempo actual en un punto: temperatura, humedad, viento y radiación solar (el ozono sube con sol y calor).',
        inputSchema: { type: 'object', properties: ubicacion, additionalProperties: false },
        /** --------------------
         * Diseño lógico: args --> ejecutar() --> Promesa con el resultado de la operación.
         * Entrada: args.
         * Salida: Promesa con el resultado de la operación.
         * Descripción: Devuelve { calculado a partir del estado y parámetros actuales.
         * -------------------- */
        async ejecutar(args) {
            const { lat, lon } = punto(args);
            const d = await openMeteo('api.open-meteo.com', {
                latitude: lat, longitude: lon, current: 'temperature_2m,relative_humidity_2m,wind_speed_10m,shortwave_radiation',
            });
            const c = d.current;
            return {
                fuente: 'Open-Meteo Forecast',
                hora_local: c.time,
                temperatura_c: c.temperature_2m, humedad_relativa: c.relative_humidity_2m,
                viento_kmh: c.wind_speed_10m, radiacion_solar_wm2: c.shortwave_radiation,
            };
        },
    },
]);
