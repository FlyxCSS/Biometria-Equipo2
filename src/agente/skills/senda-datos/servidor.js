#!/usr/bin/env node
/*
 * Nombre: servidor.js (senda-datos)
 * Descripción: MCP de solo lectura sobre la API REST de SENDA con el token del usuario que pregunta.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 30/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Expone sesión, última medición del parque e historial propio al asistente sin escribir nada.
 */
'use strict';

const { servirMcp, pedirJson, numero, ErrorHerramienta } = require('../_comun/mcp-stdio.js');

const API = (process.env.SENDA_API || 'https://jvaldeo.upv.edu.es/senda/api/v1').replace(/\/+$/, '');

/** --------------------
 * Diseño lógico: ppb --> estadoOzono() --> Resultado de la operación descrita; conserva sus errores y valores de ausencia.
 * Entrada: ppb.
 * Salida: Resultado de la operación descrita; conserva sus errores y valores de ausencia.
 * Descripción: Estado según los umbrales de la app (CalidadAire, umbral 60 ppb).
 * -------------------- */
function estadoOzono(ppb) {
    if (ppb < 45) return 'buena';
    if (ppb < 75) return 'moderada';
    return 'mala';
}

/** --------------------
 * Diseño lógico: ruta --> leer() --> Promesa con el resultado de la operación.
 * Entrada: ruta.
 * Salida: Promesa con el resultado de la operación.
 * Descripción: GET autenticado a la API; nunca registra ni devuelve el token. Solo métodos de lectura.
 * -------------------- */
async function leer(ruta) {
    const token = process.env.SENDA_TOKEN || '';
    if (!/^[a-f0-9]{64}$/.test(token)) {
        throw new ErrorHerramienta('No hay sesión de SENDA configurada (SENDA_TOKEN). Solo se pueden consultar fuentes externas.');
    }
    const { estado, cuerpo } = await pedirJson(API + ruta, {
        headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
    });
    if (cuerpo?.ok !== true) {
        const mensaje = cuerpo?.error?.mensaje || 'La API de SENDA no ha podido responder.';
        throw new ErrorHerramienta(`SENDA (${estado}): ${mensaje}`);
    }
    return cuerpo.data;
}

/** --------------------
 * Diseño lógico: ninguna --> sesion() --> Promesa con el resultado de la operación.
 * Entrada: ninguna.
 * Salida: Promesa con el resultado de la operación.
 * Descripción: Devuelve { nombre: usuario.nombre, rol: usuario.rol, id_parque: usuario.id_parque, llavero: usuario.llavero, sesion_expira_en: expira_en } calculado a partir del estado y parámetros actuales.
 * -------------------- */
async function sesion() {
    const { usuario, expira_en } = await leer('/sesiones/actual');
    // Sin correo ni foto: el modelo no los necesita para responder.
    return { nombre: usuario.nombre, rol: usuario.rol, id_parque: usuario.id_parque, llavero: usuario.llavero, sesion_expira_en: expira_en };
}

servirMcp('senda-datos', '0.1.0', [
    {
        name: 'sesion_actual',
        description: 'Devuelve nombre, rol (trabajador, jefe_parque, organizacion, proveedor), parque y llavero de la cuenta de SENDA que pregunta. Úsala primero para saber qué datos puede ver.',
        inputSchema: { type: 'object', properties: {}, additionalProperties: false },
        ejecutar: sesion,
    },
    {
        name: 'ultima_medicion_parque',
        description: 'Última lectura de ozono (O3, ppb) entre todos los llaveros del parque del usuario, con su estado según los umbrales de la app. Solo para el rol jefe_parque.',
        inputSchema: { type: 'object', properties: {}, additionalProperties: false },
        /** --------------------
         * Diseño lógico: ninguna --> ejecutar() --> Promesa con el resultado de la operación.
         * Entrada: ninguna.
         * Salida: Promesa con el resultado de la operación.
         * Descripción: Consulta la última lectura del parque de la cuenta y devuelve la posición redondeada para contexto ambiental.
         * -------------------- */
        async ejecutar() {
            const { id_parque } = await sesion();
            if (!id_parque) throw new ErrorHerramienta('La cuenta no tiene un parque asignado.');
            const datos = await leer('/parques/' + id_parque + '/mediciones/ultima');
            const m = datos.medicion;
            if (!m) return { id_parque, medicion: null, nota: 'El parque todavía no tiene mediciones de ozono.' };
            return {
                id_parque,
                medicion: {
                    valor_ppb: m.valor, estado: estadoOzono(m.valor), fecha_hora: m.fecha_hora,
                    llavero: m.nombre_micro, simulada: m.simulada,
                    // Posición redondeada (~100 m): suficiente para contexto ambiental.
                    zona_aproximada: { latitud: Number(m.latitud.toFixed(3)), longitud: Number(m.longitud.toFixed(3)) },
                },
                fuente: 'Llavero SENDA (medición orientativa)',
            };
        },
    },
    {
        name: 'mis_mediciones',
        description: 'Lecturas recientes del propio trabajador (de más nueva a más antigua) y un resumen de ozono: mínimo, máximo, media y cuántas en cada estado. Solo para el rol trabajador. Por defecto no incluye coordenadas.',
        inputSchema: {
            type: 'object',
            properties: {
                maximo: { type: 'integer', minimum: 1, maximum: 100, description: 'Número máximo de lecturas (por defecto 40).' },
                desde: { type: 'string', description: 'Fecha ISO opcional (p. ej. 2026-11-24). Solo lecturas posteriores.' },
                incluir_coordenadas: { type: 'boolean', description: 'Incluir latitud/longitud redondeadas (por defecto false).' },
            },
            additionalProperties: false,
        },
        /** --------------------
         * Diseño lógico: args --> ejecutar() --> Promesa con el resultado de la operación.
         * Entrada: args.
         * Salida: Promesa con el resultado de la operación.
         * Descripción: Pagina las lecturas propias, aplica el límite y fecha y prepara el resumen sin incluir coordenadas salvo petición explícita.
         * -------------------- */
        async ejecutar(args) {
            const maximo = numero(args.maximo, 1, 100, 40, 'maximo');
            const desde = args.desde ? Date.parse(args.desde) : null;
            if (args.desde && Number.isNaN(desde)) throw new ErrorHerramienta('desde debe ser una fecha ISO.');
            const lecturas = [];
            let cursor = null;
            // La API pagina de 20 en 20; como mucho 5 páginas.
            for (let pagina = 0; pagina < 5 && lecturas.length < maximo; pagina++) {
                const datos = await leer('/usuarios/actual/mediciones' + (cursor ? '?cursor=' + encodeURIComponent(cursor) : ''));
                let antiguas = false;
                for (const m of datos.mediciones) {
                    if (desde !== null && Date.parse(m.fecha_hora) < desde) { antiguas = true; break; }
                    lecturas.push(m);
                    if (lecturas.length >= maximo) break;
                }
                if (antiguas || !datos.siguiente) break;
                cursor = datos.siguiente;
            }
            const ozono = lecturas.filter((m) => m.unidad === 'ppb' && !m.simulada).map((m) => m.valor);
            const resumen = ozono.length === 0 ? null : {
                lecturas_ozono: ozono.length,
                minimo_ppb: Math.min(...ozono),
                maximo_ppb: Math.max(...ozono),
                media_ppb: Math.round(ozono.reduce((a, b) => a + b, 0) / ozono.length),
                por_estado: ozono.reduce((c, v) => { c[estadoOzono(v)]++; return c; }, { buena: 0, moderada: 0, mala: 0 }),
                simuladas_excluidas: lecturas.filter((m) => m.simulada).length,
            };
            return {
                fuente: 'Llaveros SENDA del usuario (mediciones orientativas)',
                resumen,
                lecturas: lecturas.map((m) => ({
                    fecha_hora: m.fecha_hora, valor: m.valor, unidad: m.unidad, llavero: m.nombre_micro, simulada: m.simulada,
                    ...(m.unidad === 'ppb' ? { estado: estadoOzono(m.valor) } : {}),
                    ...(args.incluir_coordenadas ? { latitud: Number(m.latitud.toFixed(3)), longitud: Number(m.longitud.toFixed(3)) } : {}),
                })),
            };
        },
    },
]);
