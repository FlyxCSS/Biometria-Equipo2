/*
 * Nombre: soporte.js
 * Descripción: Soporte técnico tipo foro, compartido por admin (bandeja), organización y jefe de parque (consultas).
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: El técnico ve todas las consultas (también las del formulario de contacto), filtra, responde y cierra;
 *             jefes y organizaciones abren consultas y siguen solo las suyas.
 */
'use strict';
const ESTADOS_HILO = { abierto: 'Pendiente', respondido: 'Respondida', cerrado: 'Resuelta' };

const Soporte = {
    tecnico: false,
    hiloAbierto: null,

    /** --------------------
     * Diseño lógico: contenedor, tecnico --> montar() --> Promesa de carga de consultas y apertura de la seleccionada.
     * Entrada: contenedor, tecnico.
     * Salida: Promesa de carga de consultas y apertura de la seleccionada.
     * Descripción: Crea la sección de soporte dentro del contenedor y carga las consultas.
     * -------------------- */
    montar(contenedor, tecnico) {
        Soporte.tecnico = tecnico;
        contenedor.classList.add('soporte');
        contenedor.innerHTML = `
          <div class="fila titulo-soporte">
            <div class="acciones-soporte"><label class="filtro" id="filtro-soporte" hidden>Estado <select id="estado-soporte"><option value="">Todas</option><option value="abierto">Pendientes</option><option value="respondido">Respondidas</option><option value="cerrado">Resueltas</option></select></label><button id="recargar-soporte" class="secundario boton-recargar" type="button" aria-label="Actualizar" title="Actualizar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 5v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2M20 19v-4h-4"/></svg></button></div></div>
          <div id="buscador-consultas" class="filtro-consultas"><label>Organización<input id="buscar-consulta" type="search" list="organizaciones-consulta" placeholder="Buscar por organización"></label><datalist id="organizaciones-consulta"></datalist></div><p id="explicacion-soporte" class="nota"></p>
          <div class="columnas-soporte">
            <div class="tarjeta lista-soporte">
              <form id="form-consulta" hidden><h3>Nueva consulta</h3><label for="asunto-consulta">Asunto</label><input id="asunto-consulta" name="asunto" minlength="4" maxlength="150" required placeholder="Ej.: El llavero no envía mediciones"><label for="mensaje-consulta">Describe el problema</label><textarea id="mensaje-consulta" name="mensaje" rows="4" minlength="10" maxlength="4000" required placeholder="Qué ha pasado, cuándo y en qué dispositivo…"></textarea><button type="submit">Crear consulta</button></form>
              <ul id="lista-hilos" class="lista-hilos" aria-live="polite"></ul>
            </div>
            <article id="detalle-hilo" class="tarjeta detalle-hilo" aria-live="polite"></article>
          </div>`;
        const filtros=elemento('buscador-consultas');
        filtros.prepend(elemento('buscar-consulta').closest('label'));
        filtros.append(elemento('filtro-soporte'),elemento('recargar-soporte'));
        if(!tecnico){filtros.hidden=false;filtros.querySelector('label').hidden=true;}
        elemento('explicacion-soporte').textContent = tecnico
            ? 'Aquí llegan las solicitudes del formulario de contacto y las consultas de jefes de parque y organizaciones. Al responder, la persona recibe también un correo.'
            : '¿Algo no funciona o tienes una duda? Abre una consulta: el equipo técnico de OZORA te responderá aquí y por correo.';
        elemento('filtro-soporte').hidden = !tecnico;
        elemento('buscador-consultas').hidden=false;
        elemento('buscar-consulta').addEventListener('input',()=>Soporte.cargar());
        const formulario=elemento('form-consulta');
        formulario.hidden=false;
        const dialogo=document.createElement('dialog');dialogo.id='dialogo-consulta';dialogo.className='dialogo-consulta';dialogo.setAttribute('aria-label','Nueva consulta');
        const cerrar=document.createElement('button');cerrar.type='button';cerrar.className='secundario';cerrar.textContent='Cancelar';cerrar.addEventListener('click',()=>dialogo.close());
        formulario.append(cerrar);dialogo.append(formulario);contenedor.append(dialogo);
        if(!tecnico){const crear=document.createElement('button');crear.type='button';crear.className='boton-nueva-consulta';crear.textContent='+ Consulta';crear.setAttribute('aria-label','Nueva consulta');crear.addEventListener('click',()=>{dialogo.showModal();elemento('asunto-consulta').focus();});elemento('recargar-soporte').before(crear);}

        elemento('detalle-hilo').replaceChildren(parrafo('Selecciona una consulta para ver la conversación.', 'nota'));
        elemento('form-consulta').addEventListener('submit', Soporte.crearConsulta);
        elemento('recargar-soporte').addEventListener('click', evento => {
            // La flecha gira mientras se recargan las consultas.
            // Como mínimo una vuelta completa (0,8 s) aunque la recarga sea instantánea.
            const boton = evento.currentTarget;
            if (boton.classList.contains('cargando')) return;
            boton.classList.add('cargando'); boton.setAttribute('aria-busy', 'true');
            Promise.all([Promise.resolve(Soporte.cargar()).catch(() => {}), new Promise(fin => setTimeout(fin, 800))])
                .finally(() => { boton.classList.remove('cargando'); boton.removeAttribute('aria-busy'); });
        });
        elemento('estado-soporte').addEventListener('change', Soporte.cargar);
        return Soporte.cargar().then(()=>{const id=Number(new URLSearchParams(location.search).get('consulta'));if(Number.isSafeInteger(id)&&id>0)return Soporte.abrir(id);});
    },

    /** --------------------
     * Diseño lógico: iso --> fechaCorta() --> Text: fecha y hora locales o texto vacío.
     * Entrada: iso.
     * Salida: Text: fecha y hora locales o texto vacío.
     * Descripción: Formatea una fecha ISO con fecha y hora locales de España, o devuelve texto vacío si falta.
     * -------------------- */
    fechaCorta(iso) {
        return iso ? new Date(iso).toLocaleString('es-ES', { dateStyle: 'short', timeStyle: 'short' }) : '';
    },

    /** --------------------
     * Diseño lógico: estado --> chipEstado() --> HTMLSpanElement con estado y clase de color.
     * Entrada: estado.
     * Salida: HTMLSpanElement con estado y clase de color.
     * Descripción: Crea una etiqueta visual con el nombre y clase de color del estado de consulta.
     * -------------------- */
    chipEstado(estado) {
        const chip = document.createElement('span');
        chip.className = `chip-estado estado-${estado}`;
        chip.textContent = ESTADOS_HILO[estado] || estado;
        return chip;
    },

    /** --------------------
     * Diseño lógico: ninguna --> cargar() --> Promesa sin valor de retorno.
     * Entrada: ninguna.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Carga la lista de consultas (con filtro de estado para el técnico).
     * -------------------- */
    async cargar() {
        const lista = elemento('lista-hilos');
        const boton = elemento('recargar-soporte');
        boton.disabled = true;
        try {
            const estado = Soporte.tecnico ? elemento('estado-soporte').value : '';
            const { hilos } = await conSesion(() => logica.listarHilos(Sesion.token(), estado));
            lista.replaceChildren();
            if (!hilos.length) {
                const vacio = document.createElement('li');
                vacio.className = 'vacio';
                vacio.textContent = Soporte.tecnico ? 'No hay consultas con este filtro.' : 'Aún no has abierto ninguna consulta.';
                lista.append(vacio);
            }
            const recomendaciones=elemento('organizaciones-consulta');recomendaciones.replaceChildren(...[...new Set(hilos.map(h=>h.organizacion_contacto).filter(Boolean))].sort().map(nombre=>new Option(nombre,nombre)));
            const filtrados=Soporte.tecnico?hilos.filter(h=>coincidePanel(elemento('buscar-consulta').value,h.organizacion_contacto)):hilos;
            if(hilos.length && !filtrados.length)lista.append(parrafo('No hay consultas que coincidan con esta organización.'));
            for (const hilo of filtrados) {
                const item = document.createElement('li');
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'hilo' + (hilo.id_hilo === Soporte.hiloAbierto ? ' activo' : '');
                boton.dataset.hilo = String(hilo.id_hilo);
                const cabecera = document.createElement('span');
                cabecera.className = 'hilo-cabecera';
                const asunto = document.createElement('strong');
                asunto.textContent = hilo.asunto;
                cabecera.append(asunto, Soporte.chipEstado(hilo.estado));
                const meta = document.createElement('span');
                meta.className = 'hilo-meta';
                const origen = hilo.origen === 'contacto' ? 'Web pública' : 'Soporte';
                meta.textContent = (Soporte.tecnico ? `${hilo.nombre_contacto} · ${hilo.organizacion_contacto} · ${origen} · ` : '')
                    + `${hilo.mensajes ?? 0} mensaje${hilo.mensajes === 1 ? '' : 's'} · ${Soporte.fechaCorta(hilo.actualizado_en)}`;
                boton.append(cabecera, meta);
                boton.addEventListener('click', () => Soporte.abrir(hilo.id_hilo));
                item.append(boton);
                lista.append(item);
            }
        } catch (error) {
            lista.replaceChildren(parrafo('No se han podido cargar las consultas. Pulsa Actualizar para reintentar.', 'nota'));
            mensaje(error.message, true);
        } finally { boton.disabled = false; }
    },

    /** --------------------
     * Diseño lógico: id --> abrir() --> Promesa sin valor de retorno.
     * Entrada: id.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Abre una consulta y muestra la conversación con el formulario de respuesta.
     * -------------------- */
    async abrir(id) {
        const detalle = elemento('detalle-hilo');
        Soporte.hiloAbierto = id;
        for (const boton of document.querySelectorAll('#lista-hilos .hilo')) boton.classList.toggle('activo', boton.dataset.hilo === String(id));
        detalle.replaceChildren(parrafo('Cargando conversación…', 'nota'));
        try {
            const { hilo, mensajes } = await conSesion(() => logica.verHilo(Sesion.token(), id));
            const tecnico = Soporte.tecnico;
            const cabecera = document.createElement('div');
            cabecera.className = 'fila';
            const titulo = document.createElement('h3');
            titulo.textContent = hilo.asunto;
            cabecera.append(titulo, Soporte.chipEstado(hilo.estado));
            const meta = parrafo(tecnico
                ? `${hilo.nombre_contacto} <${hilo.correo_contacto}> · ${hilo.organizacion_contacto} · ${hilo.origen === 'contacto' ? 'Formulario de la web pública' : 'Soporte del panel'}`
                : `Abierta el ${Soporte.fechaCorta(hilo.creado_en)}`, 'nota');
            const conversacion = document.createElement('ol');
            conversacion.className = 'conversacion';
            for (const m of mensajes) {
                const burbuja = document.createElement('li');
                burbuja.className = 'burbuja' + (m.id_autor !== null && Number(m.id_autor) === Number(Sesion.usuario()?.id_usuario) ? ' propio' : '');
                const autor = document.createElement('span');
                autor.className = 'autor';
                autor.textContent = `${m.autor} · ${Soporte.fechaCorta(m.creado_en)}`;
                const texto = document.createElement('p');
                texto.textContent = m.texto; // El texto del usuario nunca se interpreta como HTML.
                burbuja.append(autor, texto);
                conversacion.append(burbuja);
            }
            detalle.replaceChildren(cabecera, meta, conversacion);
            if (hilo.estado !== 'cerrado' || tecnico) detalle.append(Soporte.formularioRespuesta(hilo));
            else detalle.append(parrafo('Esta consulta está cerrada. Si necesitas más ayuda, abre una nueva.', 'nota'));
            if (tecnico) {
                const alternar = document.createElement('button');
                alternar.type = 'button';
                alternar.className = 'secundario';
                alternar.textContent = hilo.estado === 'cerrado' ? 'Reabrir consulta' : 'Marcar como resuelta y cerrar';
                alternar.addEventListener('click', async () => {
                    alternar.disabled = true;
                    try {
                        const r = await conSesion(() => logica.cambiarEstadoHilo(Sesion.token(), id, { estado: hilo.estado === 'cerrado' ? 'abierto' : 'cerrado' }));
                        await Soporte.cargar();
                        await Soporte.abrir(id);
                        mensaje(r.mensaje);
                    } catch (error) { mensaje(error.message, true); alternar.disabled = false; }
                });
                detalle.append(alternar);
            }
            conversacion.lastElementChild?.scrollIntoView({ block: 'nearest' });
        } catch (error) {
            detalle.replaceChildren(parrafo(error.message, 'nota'));
        }
    },

    /** --------------------
     * Diseño lógico: hilo --> formularioRespuesta() --> HTMLFormElement de respuesta con validación y aviso.
     * Entrada: hilo.
     * Salida: HTMLFormElement de respuesta con validación y aviso.
     * Descripción: Formulario para responder a una consulta.
     * -------------------- */
    formularioRespuesta(hilo) {
        const tecnico = Soporte.tecnico;
        const formulario = document.createElement('form');
        formulario.id = 'form-respuesta';
        formulario.className = 'form-respuesta';
        const etiqueta = document.createElement('label');
        etiqueta.htmlFor = 'texto-respuesta';
        etiqueta.textContent = tecnico ? `Responder a ${hilo.nombre_contacto}` : 'Añadir un mensaje';
        const campo = document.createElement('textarea');
        campo.id = 'texto-respuesta';
        campo.name = 'texto';
        campo.rows = 3;
        campo.minLength = 2;
        campo.maxLength = 4000;
        campo.required = true;
        campo.placeholder = tecnico ? 'Escribe la respuesta. Le llegará también por correo.' : 'Añade más detalles o responde al técnico…';
        const aviso = document.createElement('div');
        aviso.id = 'aviso-form-respuesta';
        aviso.className = 'aviso-formulario';
        aviso.setAttribute('role', 'status');
        aviso.tabIndex = -1;
        aviso.hidden = true;
        const enviar = document.createElement('button');
        enviar.type = 'submit';
        enviar.textContent = tecnico ? 'Enviar respuesta' : 'Enviar mensaje';
        formulario.append(etiqueta, campo, aviso, enviar);
        formulario.addEventListener('submit', evento => ejecutarFormulario(evento, async () => {
            const r = await conSesion(() => logica.responderHilo(Sesion.token(), hilo.id_hilo, { texto: campo.value }));
            await Soporte.cargar();
            await Soporte.abrir(hilo.id_hilo);
            mensaje(r.mensaje);
        }));
        return formulario;
    },

    /** --------------------
     * Diseño lógico: evento --> crearConsulta() --> Promesa sin valor de retorno.
     * Entrada: evento.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Jefe u organización abre una consulta nueva.
     * -------------------- */
    async crearConsulta(evento) {
        await ejecutarFormulario(evento, async () => {
            const datos = await conSesion(() => logica.crearHilo(Sesion.token(), {
                asunto: elemento('asunto-consulta').value, mensaje: elemento('mensaje-consulta').value,
            }));
            elemento('form-consulta').reset();
            elemento('dialogo-consulta').close();
            mensaje(datos.mensaje);
            await Soporte.cargar();
            await Soporte.abrir(datos.id_hilo);
        });
    },
};
