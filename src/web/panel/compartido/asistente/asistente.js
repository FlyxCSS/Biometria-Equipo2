/*
 * Nombre: asistente.js
 * Descripción: Chat flotante del asistente ambiental, compartido por todos los paneles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Botón redondo + conversación con POST /api/v1/asistente. El texto llega como datos: se pinta con
 *             textContent y solo **negrita**, _cursiva_ y listas "- " se convierten en etiquetas.
 */
'use strict';
const SUGERENCIAS_ASISTENTE = {
    jefe_parque: ['¿Cuál ha sido la última medición del parque?', '¿Se parece lo que mide el llavero al modelo europeo?', '¿Cómo doy de alta a un trabajador?'],
    proveedor: ['¿Cómo está el aire ahora en el parque?', '¿Qué es SENDA?', '¿Cómo funciona el soporte técnico?'],
    otros: ['¿Cómo está el aire ahora en el parque?', '¿Qué tiempo hace y cómo afecta al ozono?', '¿Qué es el ozono?'],
};

const Asistente = {
    historial: [],

    /** --------------------
     * Diseño lógico: usuario --> montar() --> Ninguna (sin valor de retorno).
     * Entrada: usuario.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Añade el botón y el panel del chat a la página y saluda al usuario.
     * -------------------- */
    montar(usuario) {
        const lanzador = document.createElement('button');
        lanzador.id = 'abrir-asistente';
        lanzador.className = 'lanzador-asistente';
        lanzador.type = 'button';
        lanzador.setAttribute('aria-expanded', 'false');
        lanzador.setAttribute('aria-controls', 'asistente');
        lanzador.setAttribute('aria-label', 'Abrir el asistente ambiental');
        lanzador.title = 'Asistente ambiental';
        lanzador.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.2c4.9 0 8.8 3.7 8.8 8.3s-3.9 8.3-8.8 8.3c-1.4 0-2.7-.3-3.9-.9l-4.5 1.5L5 16.3c-1-1.4-1.8-3-1.8-4.8 0-4.6 3.9-8.3 8.8-8.3z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><circle cx="8.3" cy="11.5" r="1.15" fill="currentColor"/><circle cx="12" cy="11.5" r="1.15" fill="currentColor"/><circle cx="15.7" cy="11.5" r="1.15" fill="currentColor"/></svg>';
        const panel = document.createElement('aside');
        panel.id = 'asistente';
        panel.className = 'asistente';
        panel.setAttribute('aria-label', 'Asistente ambiental');
        panel.hidden = true;
        panel.innerHTML = `
          <div class="cabecera-asistente"><div><p class="ceja">Asistente ambiental</p><p class="sub-asistente">Tus datos de SENDA + calidad del aire + internet</p></div><button id="cerrar-asistente" class="cerrar-asistente" type="button" aria-label="Cerrar el asistente">×</button></div>
          <div id="conversacion-asistente" class="mensajes-asistente" aria-live="polite"></div>
          <div id="sugerencias-asistente" class="sugerencias-asistente"></div>
          <form id="form-asistente" class="form-asistente"><label class="solo-lector" for="pregunta-asistente">Tu pregunta</label><textarea id="pregunta-asistente" rows="2" maxlength="1000" placeholder="Pregunta sobre el aire o tus mediciones…" required></textarea><button type="submit" aria-label="Enviar pregunta">Enviar</button></form>
          <p class="nota pie-asistente">Información orientativa. No sustituye a fuentes oficiales ni a consejo médico.</p>`;
        document.body.append(lanzador, panel);

        lanzador.addEventListener('click', () => Asistente.alternar(true));
        elemento('cerrar-asistente').addEventListener('click', () => Asistente.alternar(false));
        elemento('form-asistente').addEventListener('submit', Asistente.preguntar);
        elemento('pregunta-asistente').addEventListener('keydown', evento => {
            // Intro envía; Mayús+Intro hace salto de línea.
            if (evento.key === 'Enter' && !evento.shiftKey) { evento.preventDefault(); elemento('form-asistente').requestSubmit(); }
        });
        panel.addEventListener('keydown', evento => { if (evento.key === 'Escape') Asistente.alternar(false); });

        Asistente.burbuja('respuesta', `Hola, ${usuario.nombre.split(' ')[0]}. Puedo consultar tus datos de SENDA, la calidad del aire y el tiempo en la zona, y resolver dudas de la app y la web. ¿Qué quieres saber?`);
        const sugerencias = elemento('sugerencias-asistente');
        for (const texto of SUGERENCIAS_ASISTENTE[usuario.rol] || SUGERENCIAS_ASISTENTE.otros) {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.textContent = texto;
            boton.addEventListener('click', () => { elemento('pregunta-asistente').value = texto; elemento('form-asistente').requestSubmit(); });
            sugerencias.append(boton);
        }
    },

    /** --------------------
     * Diseño lógico: abrir --> alternar() --> Ninguna (sin valor de retorno).
     * Entrada: abrir.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Abre o cierra el panel del chat y lleva el foco donde corresponde.
     * -------------------- */
    alternar(abrir) {
        elemento('asistente').hidden = !abrir;
        elemento('abrir-asistente').setAttribute('aria-expanded', String(abrir));
        (abrir ? elemento('pregunta-asistente') : elemento('abrir-asistente')).focus();
    },

    /** --------------------
     * Diseño lógico: contenedor, texto --> conFormato() --> Ninguna (sin valor de retorno).
     * Entrada: contenedor, texto.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Convierte el texto de la respuesta en párrafos y listas sin interpretar HTML.
     * -------------------- */
    conFormato(contenedor, texto) {
        const enLinea = /** Entrada: contenido, clase. Salida: Nodo DOM. Descripción: Construye la línea de contenido del mensaje del asistente. */ (destino, linea) => {
            for (const trozo of linea.split(/(\*\*[^*]+\*\*|_[^_]+_)/g)) {
                if (!trozo) continue;
                const marca = trozo.startsWith('**') && trozo.endsWith('**') ? 'strong' : trozo.length > 2 && trozo.startsWith('_') && trozo.endsWith('_') ? 'em' : '';
                if (!marca) { destino.append(trozo); continue; }
                const nodo = document.createElement(marca);
                nodo.textContent = marca === 'strong' ? trozo.slice(2, -2) : trozo.slice(1, -1);
                destino.append(nodo);
            }
        };
        for (const bloque of texto.split(/\n{2,}/)) {
            const lineas = bloque.split('\n').filter(l => l.trim());
            if (!lineas.length) continue;
            if (lineas.every(l => /^\s*[-*•] /.test(l))) {
                const lista = document.createElement('ul');
                for (const l of lineas) { const item = document.createElement('li'); enLinea(item, l.replace(/^\s*[-*•] /, '')); lista.append(item); }
                contenedor.append(lista);
            } else {
                const p = document.createElement('p');
                lineas.forEach((l, i) => { if (i) p.append(document.createElement('br')); enLinea(p, l); });
                contenedor.append(p);
            }
        }
    },

    /** --------------------
     * Diseño lógico: tipo, texto = '', extra = {} --> burbuja() --> Valor devuelto: burbuja.
     * Entrada: tipo, texto = '', extra = {}.
     * Salida: Valor devuelto: burbuja.
     * Descripción: Añade una burbuja al chat. tipo: usuario | respuesta | error | escribiendo.
     * -------------------- */
    burbuja(tipo, texto = '', extra = {}) {
        const burbuja = document.createElement('div');
        burbuja.className = 'burbuja-asistente ' + (tipo === 'escribiendo' ? 'respuesta' : tipo);
        if (tipo === 'escribiendo') {
            burbuja.setAttribute('aria-label', 'El asistente está consultando las fuentes');
            burbuja.innerHTML = '<span class="escribiendo"><i></i><i></i><i></i></span>';
        } else if (tipo === 'usuario') {
            burbuja.textContent = texto;
        } else {
            Asistente.conFormato(burbuja, texto);
        }
        if (extra.fuentes?.length) {
            const fuentes = document.createElement('div');
            fuentes.className = 'fuentes-asistente';
            fuentes.append('Fuentes:');
            for (const fuente of extra.fuentes) {
                let nodo;
                if (/^https?:\/\//.test(fuente)) {
                    nodo = document.createElement('a');
                    nodo.href = fuente; nodo.target = '_blank'; nodo.rel = 'noopener noreferrer';
                    nodo.textContent = new URL(fuente).hostname.replace(/^www\./, '');
                } else {
                    nodo = document.createElement('span');
                    nodo.textContent = fuente;
                }
                fuentes.append(nodo);
            }
            burbuja.append(fuentes);
        }
        if (extra.modo === 'demostracion') {
            const modo = document.createElement('span');
            modo.className = 'modo-asistente';
            modo.textContent = 'Modo demostración';
            burbuja.append(modo);
        }
        const conversacion = elemento('conversacion-asistente');
        conversacion.append(burbuja);
        conversacion.scrollTop = conversacion.scrollHeight;
        return burbuja;
    },

    /** --------------------
     * Diseño lógico: evento --> preguntar() --> Promesa sin valor de retorno.
     * Entrada: evento.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Envía la pregunta con el historial reciente y pinta la respuesta.
     * -------------------- */
    async preguntar(evento) {
        evento.preventDefault();
        const campo = elemento('pregunta-asistente');
        const boton = elemento('form-asistente').querySelector('button[type="submit"]');
        const pregunta = campo.value.trim();
        if (!pregunta || boton.disabled) return;
        elemento('sugerencias-asistente').hidden = true;
        Asistente.burbuja('usuario', pregunta);
        campo.value = '';
        boton.disabled = true;
        const espera = Asistente.burbuja('escribiendo');
        try {
            const datos = await conSesion(() => logica.preguntarAsistente(Sesion.token(), { pregunta, historial: Asistente.historial.slice(-10) }));
            espera.remove();
            Asistente.burbuja('respuesta', datos.respuesta, datos);
            Asistente.historial.push({ rol: 'usuario', texto: pregunta }, { rol: 'asistente', texto: datos.respuesta });
        } catch (error) {
            espera.remove();
            Asistente.burbuja('error', error.message);
        } finally {
            boton.disabled = false;
            campo.focus();
        }
    },
};
