#!/usr/bin/env node
/*
 * Nombre: probar.js
 * Descripción: Prueba de humo de los servidores MCP del asistente: protocolo, herramientas y fuentes reales.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 30/11/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Comprueba que cada MCP arranca, lista sus herramientas y responde (con y sin sesión de SENDA).
 * Uso: node src/agente/skills/probar.js   (con SENDA_TOKEN definido prueba también los datos propios)
 */
'use strict';

const { spawn } = require('node:child_process');
const path = require('node:path');
const readline = require('node:readline');

/** --------------------
 * Diseño lógico: servidor, entorno = {} --> conectar() --> Resultado de la operación descrita; conserva sus errores y valores de ausencia.
 * Entrada: servidor, entorno = {}.
 * Salida: Resultado de la operación descrita; conserva sus errores y valores de ausencia.
 * Descripción: Cliente MCP mínimo por stdio para la prueba.
 * -------------------- */
function conectar(servidor, entorno = {}) {
    const hijo = spawn(process.execPath, [path.join(__dirname, servidor)], {
        env: { ...process.env, ...entorno }, stdio: ['pipe', 'pipe', 'inherit'],
    });
    const pendientes = new Map();
    let siguiente = 1;
    readline.createInterface({ input: hijo.stdout }).on('line', (linea) => {
        const mensaje = JSON.parse(linea);
        pendientes.get(mensaje.id)?.(mensaje);
        pendientes.delete(mensaje.id);
    });
    const pedir = /** Entrada: método, parámetros. Salida: Promesa de respuesta MCP. Descripción: Asigna identificador, registra espera y envía la petición al proceso hijo. */ (method, params) => new Promise((resolver, rechazar) => {
        const id = siguiente++;
        const reloj = setTimeout(() => rechazar(new Error(`${servidor}: sin respuesta a ${method}`)), 20000);
        pendientes.set(id, (m) => { clearTimeout(reloj); resolver(m); });
        hijo.stdin.write(JSON.stringify({ jsonrpc: '2.0', id, method, params }) + '\n');
    });
    const notificar = /** Entrada: método. Salida: Ninguna. Descripción: Envía una notificación MCP que no espera respuesta. */ (method) => hijo.stdin.write(JSON.stringify({ jsonrpc: '2.0', method }) + '\n');
    return { pedir, notificar, cerrar: /** Entrada: ninguna. Salida: B. Descripción: Termina el proceso hijo de la prueba MCP. */ () => hijo.kill() };
}

let fallos = 0;
/** --------------------
 * Diseño lógico: condicion, mensaje --> comprobar() --> Ninguna (sin valor de retorno).
 * Entrada: condicion, mensaje.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Imprime el resultado de la comprobación e incrementa el contador de fallos si no se cumple.
 * -------------------- */
function comprobar(condicion, mensaje) {
    console.log((condicion ? '  ok   ' : '  FALLO ') + mensaje);
    if (!condicion) fallos++;
}

/** --------------------
 * Diseño lógico: cliente --> iniciar() --> Promesa con el resultado de la operación.
 * Entrada: cliente.
 * Salida: Promesa con el resultado de la operación.
 * Descripción: Devuelve r.result calculado a partir del estado y parámetros actuales.
 * -------------------- */
async function iniciar(cliente) {
    const r = await cliente.pedir('initialize', { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'probar', version: '1' } });
    cliente.notificar('notifications/initialized');
    return r.result;
}

const texto = /** Entrada: resultado de herramienta. Salida: Text. Descripción: Extrae el texto del contenido de la respuesta MCP para comprobarlo. */ (r) => r.result?.content?.[0]?.text ?? '';

/** --------------------
 * Diseño lógico: ninguna --> main() --> Promesa sin valor de retorno.
 * Entrada: ninguna.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Arranca los MCP, comprueba protocolo y herramientas y cierra sus procesos con el resultado agregado.
 * -------------------- */
async function main() {
    console.log('medio-ambiente');
    const ambiente = conectar('medio-ambiente/servidor.js');
    try {
        const info = await iniciar(ambiente);
        comprobar(info?.serverInfo?.name === 'medio-ambiente' && info.capabilities?.tools, 'initialize');
        const lista = await ambiente.pedir('tools/list');
        const nombres = lista.result.tools.map((t) => t.name).sort().join(',');
        comprobar(nombres === 'calidad_aire_actual,ozono_por_horas,tiempo_actual', 'tools/list: ' + nombres);

        const aire = await ambiente.pedir('tools/call', { name: 'calidad_aire_actual', arguments: {} });
        const datosAire = aire.result.isError ? null : JSON.parse(texto(aire));
        comprobar(datosAire && typeof datosAire.ozono_ugm3 === 'number', 'calidad_aire_actual: O3 = ' + datosAire?.ozono_ugm3 + ' µg/m³ (' + datosAire?.ozono_ppb_aprox + ' ppb aprox.)');

        const horas = await ambiente.pedir('tools/call', { name: 'ozono_por_horas', arguments: { dias_atras: 1 } });
        const datosHoras = horas.result.isError ? null : JSON.parse(texto(horas));
        comprobar(datosHoras && datosHoras.horas.length >= 24, 'ozono_por_horas: ' + datosHoras?.horas.length + ' horas, máx. ' + datosHoras?.maximo_ugm3 + ' µg/m³');

        const tiempo = await ambiente.pedir('tools/call', { name: 'tiempo_actual', arguments: {} });
        const datosTiempo = tiempo.result.isError ? null : JSON.parse(texto(tiempo));
        comprobar(datosTiempo && typeof datosTiempo.temperatura_c === 'number', 'tiempo_actual: ' + datosTiempo?.temperatura_c + ' °C');

        const malo = await ambiente.pedir('tools/call', { name: 'tiempo_actual', arguments: { latitud: 999 } });
        comprobar(malo.result?.isError === true, 'argumentos fuera de rango → error de herramienta: ' + texto(malo));

        const desconocida = await ambiente.pedir('tools/call', { name: 'borrar_todo', arguments: {} });
        comprobar(desconocida.error?.code === -32602, 'herramienta inexistente → error de protocolo');
    } finally {
        ambiente.cerrar();
    }

    console.log('senda-datos (sin sesión)');
    const sinSesion = conectar('senda-datos/servidor.js', { SENDA_TOKEN: '' });
    try {
        await iniciar(sinSesion);
        const lista = await sinSesion.pedir('tools/list');
        const nombres = lista.result.tools.map((t) => t.name).sort().join(',');
        comprobar(nombres === 'mis_mediciones,sesion_actual,ultima_medicion_parque', 'tools/list: ' + nombres);
        const r = await sinSesion.pedir('tools/call', { name: 'sesion_actual', arguments: {} });
        comprobar(r.result?.isError === true && texto(r).includes('SENDA_TOKEN'), 'sin token → avisa de que falta la sesión');
    } finally {
        sinSesion.cerrar();
    }

    if (/^[a-f0-9]{64}$/.test(process.env.SENDA_TOKEN || '')) {
        console.log('senda-datos (con SENDA_TOKEN)');
        const conSesion = conectar('senda-datos/servidor.js');
        try {
            await iniciar(conSesion);
            const s = await conSesion.pedir('tools/call', { name: 'sesion_actual', arguments: {} });
            const sesion = s.result.isError ? null : JSON.parse(texto(s));
            comprobar(sesion && sesion.rol && !('email' in sesion), 'sesion_actual: rol ' + sesion?.rol + ' (sin correo)');
            const herramienta = sesion?.rol === 'jefe_parque' ? 'ultima_medicion_parque' : 'mis_mediciones';
            const r = await conSesion.pedir('tools/call', { name: herramienta, arguments: {} });
            comprobar(!r.result.isError, herramienta + ': ' + texto(r).slice(0, 120).replace(/\s+/g, ' '));
        } finally {
            conSesion.cerrar();
        }
    } else {
        console.log('senda-datos (con SENDA_TOKEN): omitido, no hay SENDA_TOKEN');
    }

    console.log(fallos === 0 ? '\nTodo correcto.' : `\n${fallos} comprobaciones fallidas.`);
    process.exitCode = fallos === 0 ? 0 : 1;
}

main().catch((error) => { console.error(error); process.exitCode = 1; });
