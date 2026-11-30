/*
 * Nombre: mcp-stdio.js
 * Descripción: Servidor MCP mínimo por stdio (JSON-RPC 2.0, un mensaje por línea), sin dependencias.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 30/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Base común de los servidores MCP del asistente (initialize, tools/list, tools/call, ping).
 */
'use strict';

const readline = require('node:readline');

const VERSION_PROTOCOLO = '2025-06-18';

/** Error de herramienta que se devuelve al modelo como resultado (isError), no como fallo del protocolo. */
class ErrorHerramienta extends Error {}

/** --------------------
 * Diseño lógico: nombre: Text, version: Text, herramientas: [Herramienta] --> servirMcp() -->
 * Descripción: Atiende el protocolo MCP por stdin/stdout. Cada herramienta: { name, description, inputSchema, ejecutar(args) }.
 * stdout solo transporta mensajes del protocolo; los registros van a stderr.
 * -------------------- */
function servirMcp(nombre, version, herramientas) {
    const porNombre = new Map(herramientas.map((h) => [h.name, h]));
    const enviar = (mensaje) => process.stdout.write(JSON.stringify(mensaje) + '\n');
    const responder = (id, result) => enviar({ jsonrpc: '2.0', id, result });
    const fallar = (id, code, message) => enviar({ jsonrpc: '2.0', id, error: { code, message } });

    const entrada = readline.createInterface({ input: process.stdin, crlfDelay: Infinity });
    entrada.on('line', async (linea) => {
        if (!linea.trim()) return;
        let peticion;
        try { peticion = JSON.parse(linea); } catch { return fallar(null, -32700, 'JSON no válido'); }
        const { id, method, params } = peticion;
        const esNotificacion = id === undefined || id === null;
        try {
            if (method === 'initialize') {
                return responder(id, {
                    protocolVersion: typeof params?.protocolVersion === 'string' ? params.protocolVersion : VERSION_PROTOCOLO,
                    capabilities: { tools: {} },
                    serverInfo: { name: nombre, version },
                });
            }
            if (method === 'ping') return responder(id, {});
            if (method === 'tools/list') {
                return responder(id, {
                    tools: herramientas.map(({ name, description, inputSchema }) => ({ name, description, inputSchema })),
                });
            }
            if (method === 'tools/call') {
                const herramienta = porNombre.get(params?.name);
                if (!herramienta) return fallar(id, -32602, 'Herramienta desconocida: ' + params?.name);
                try {
                    const datos = await herramienta.ejecutar(params.arguments ?? {});
                    return responder(id, { content: [{ type: 'text', text: JSON.stringify(datos, null, 2) }] });
                } catch (error) {
                    const mensaje = error instanceof ErrorHerramienta ? error.message : 'Fallo interno de la herramienta.';
                    if (!(error instanceof ErrorHerramienta)) console.error(`[${nombre}]`, error);
                    return responder(id, { content: [{ type: 'text', text: mensaje }], isError: true });
                }
            }
            if (esNotificacion) return; // notifications/initialized y similares no llevan respuesta.
            return fallar(id, -32601, 'Método no soportado: ' + method);
        } catch (error) {
            console.error(`[${nombre}]`, error);
            if (!esNotificacion) fallar(id, -32603, 'Error interno');
        }
    });
}

/** --------------------
 * Diseño lógico: url: Text, opciones: Dato --> pedirJson() -->
 * Dato <--
 * Descripción: GET con tiempo límite; traduce fallos de red a ErrorHerramienta legible para el modelo.
 * -------------------- */
async function pedirJson(url, opciones = {}) {
    let respuesta;
    try {
        respuesta = await fetch(url, { ...opciones, signal: AbortSignal.timeout(15000) });
    } catch {
        throw new ErrorHerramienta('No se ha podido contactar con ' + new URL(url).host + '.');
    }
    let cuerpo;
    try { cuerpo = await respuesta.json(); } catch { throw new ErrorHerramienta('Respuesta no válida de ' + new URL(url).host + '.'); }
    return { estado: respuesta.status, ok: respuesta.ok, cuerpo };
}

/** Valida un número dentro de un rango o usa el valor por defecto. */
function numero(valor, minimo, maximo, porDefecto, nombre) {
    if (valor === undefined || valor === null) return porDefecto;
    const n = Number(valor);
    if (!Number.isFinite(n) || n < minimo || n > maximo) {
        throw new ErrorHerramienta(`${nombre} debe estar entre ${minimo} y ${maximo}.`);
    }
    return n;
}

module.exports = { servirMcp, pedirJson, numero, ErrorHerramienta };
