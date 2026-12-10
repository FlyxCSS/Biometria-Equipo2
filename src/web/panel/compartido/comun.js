/*
 * Nombre: comun.js
 * Descripción: Utilidades comunes de las páginas de acceso y de los paneles.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Avisos accesibles, formularios sin envíos dobles, contraseñas seguras y rutas con la base de Plesk.
 */
'use strict';
const RUTA_BASE = document.documentElement.dataset.basePath || '';
const logica = new LogicaFake(RUTA_BASE);



/** --------------------
 * Diseño lógico: ruta --> url() --> Text.
 * Entrada: ruta.
 * Salida: Text.
 * Descripción: Antepone la base de la aplicación (/senda en Plesk) a una ruta interna.
 * -------------------- */
function url(ruta) { return RUTA_BASE + ruta; }



/** --------------------
 * Diseño lógico: id --> elemento() --> Dato.
 * Entrada: id.
 * Salida: Dato.
 * Descripción: Localiza un control conocido de la página.
 * -------------------- */
function elemento(id) { return document.getElementById(id); }



/** --------------------
 * Diseño lógico: texto, error = false, destino = 'mensaje' --> mensaje() --> Ninguna (sin valor de retorno).
 * Entrada: texto, error = false, destino = 'mensaje'.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Informa del resultado con texto seguro y aviso accesible.
 * -------------------- */
function mensaje(texto, error = false, destino = 'mensaje') {
    let aviso = elemento(destino) || elemento('mensaje');
    if (!aviso) { aviso=document.createElement('div');aviso.id='mensaje';aviso.setAttribute('role','status');aviso.setAttribute('aria-live','polite');document.body.append(aviso); }
    if(texto && !aviso.hidden && aviso.textContent===texto) return;
    clearTimeout(aviso.temporizador);
    aviso.textContent=texto;
    aviso.classList.add('senda-toast');aviso.classList.toggle('error',error);aviso.hidden=!texto;
    const acceso=document.querySelector('.tarjeta.estrecha:not([hidden])');
    if(acceso) { const boton=acceso.querySelector('button[type=submit]'); if(boton)boton.after(aviso);else acceso.append(aviso); }
    if(texto) aviso.temporizador=setTimeout(()=>{aviso.hidden=true;},error?4500:3500);
}



/** --------------------
 * Diseño lógico: texto, clase = '' --> parrafo() --> Dato.
 * Entrada: texto, clase = ''.
 * Salida: Dato.
 * Descripción: Crea texto de lectura sin interpretar HTML procedente del servidor.
 * -------------------- */
function parrafo(texto, clase = '') {
    const nodo = document.createElement('p');
    nodo.textContent = texto;
    nodo.className = clase;
    return nodo;
}



/** --------------------
 * Diseño lógico: valor, correo --> problemaContrasena() --> Text | null.
 * Entrada: valor, correo.
 * Salida: Text | null.
 * Descripción: Mismas reglas de contraseña segura que el servidor (Apoyo.php::validarContrasena).
 * -------------------- */
function problemaContrasena(valor, correo) {
    const bytes = new TextEncoder().encode(valor).length;
    if (bytes < 12 || bytes > 72 || valor.includes('\0')) return 'La contraseña debe tener entre 12 y 72 caracteres.';
    const faltan = [];
    if (!/\p{Lu}/u.test(valor)) faltan.push('una mayúscula');
    if (!/\p{Ll}/u.test(valor)) faltan.push('una minúscula');
    if (!/\d/.test(valor)) faltan.push('un número');
    if (!/[^\p{L}\d]/u.test(valor)) faltan.push('un símbolo (! ? # . -)');
    if (faltan.length) return `La contraseña no es segura: le falta ${faltan.join(', ')}.`;
    const minusculas = valor.toLowerCase();
    const partes = (correo.split('@')[0] || '').toLowerCase().split(/[._+\-\d]+/);
    if (partes.some(parte => parte.length >= 4 && minusculas.includes(parte)) || /(.)\1{3,}/u.test(valor)
        || /(1234|2345|3456|4567|5678|6789|abcd|qwer|asdf|password|contrase|senda|ozora)/u.test(minusculas)) {
        return 'La contraseña es fácil de adivinar: evita tu correo, el nombre de la app, secuencias (1234, abcd) o caracteres repetidos.';
    }
    return null;
}



/** --------------------
 * Diseño lógico: contenedor = document --> ocultarContrasenas() --> Ninguna (sin valor de retorno).
 * Entrada: contenedor = document.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Restablece la privacidad de los campos al terminar un formulario.
 * -------------------- */
function ocultarContrasenas(contenedor = document) {
    for (const boton of contenedor.querySelectorAll('[data-ver-contrasena]')) {
        elemento(boton.getAttribute('aria-controls')).type = 'password';
        boton.setAttribute('aria-label', 'Mostrar contraseña');
        boton.title = 'Mostrar contraseña';
        boton.setAttribute('aria-pressed', 'false');
    }
}



/** --------------------
 * Diseño lógico: evento, operacion --> ejecutarFormulario() --> Promesa sin valor de retorno.
 * Entrada: evento, operacion.
 * Salida: Promesa sin valor de retorno.
 * Descripción: Evita envíos repetidos y presenta errores junto al botón sin perder el formulario.
 * -------------------- */
async function ejecutarFormulario(evento, operacion) {
    evento.preventDefault();
    const formulario = evento.currentTarget;
    const boton = formulario.querySelector('button[type="submit"]');
    const destino = `aviso-${formulario.id}`;
    if (boton.disabled) return;
    boton.disabled = true;
    for (const campo of formulario.querySelectorAll('[aria-invalid]')) {
        campo.removeAttribute('aria-invalid');
        campo.removeAttribute('aria-describedby');
    }
    mensaje('', false, destino);
    try { await operacion(); }
    catch (error) {
        for (const campo of formulario.querySelectorAll('input')) {
            if (error.campos?.[campo.name]) {
                campo.setAttribute('aria-invalid', 'true');
                campo.setAttribute('aria-describedby', destino);
            }
        }
        mensaje(error.message, true, destino);
    }
    finally { boton.disabled = false; }
}



/** --------------------
 * Diseño lógico: evento --> alternarContrasena() --> Ninguna (sin valor de retorno).
 * Entrada: evento.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Muestra u oculta exclusivamente el campo asociado al botón.
 * -------------------- */
function alternarContrasena(evento) {
    const boton = evento.currentTarget;
    const campo = elemento(boton.getAttribute('aria-controls'));
    const visible = campo.type === 'password';
    campo.type = visible ? 'text' : 'password';
    const etiqueta = visible ? 'Ocultar contraseña' : 'Mostrar contraseña';
    boton.setAttribute('aria-label', etiqueta);
    boton.title = etiqueta;
    boton.setAttribute('aria-pressed', String(visible));
}



/** --------------------
 * Diseño lógico: ninguna --> prepararFormularios() --> Ninguna (sin valor de retorno).
 * Entrada: ninguna.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Añade el botón de ver contraseña y un aviso junto al botón de cada formulario de la página.
 * -------------------- */
function prepararFormularios() {
    for (const campo of document.querySelectorAll('input[type="password"]')) {
        if (campo.parentElement.classList.contains('campo-contrasena')) continue; // Ya preparado.
        const boton = document.createElement('button');
        boton.type = 'button'; // Mostrar la clave nunca debe enviar el formulario.
        boton.className = 'ver-contrasena';
        boton.setAttribute('aria-label', 'Mostrar contraseña');
        boton.title = 'Mostrar contraseña';
        boton.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="ojo-tachado" d="m3 3 18 18"/></svg>';
        boton.dataset.verContrasena = '';
        boton.setAttribute('aria-controls', campo.id);
        boton.setAttribute('aria-pressed', 'false');
        boton.addEventListener('click', alternarContrasena);
        const grupo = document.createElement('div');
        grupo.className = 'campo-contrasena';
        campo.before(grupo);
        grupo.append(campo, boton);
    }
    for (const formulario of document.querySelectorAll('form[id]')) {
        if (elemento(`aviso-${formulario.id}`)) continue;
        const aviso = document.createElement('div');
        aviso.id = `aviso-${formulario.id}`;
        aviso.className = 'aviso-formulario';
        aviso.setAttribute('role', 'status');
        aviso.setAttribute('aria-live', 'polite');
        aviso.tabIndex = -1;
        aviso.hidden = true;
        formulario.querySelector('button[type="submit"]').before(aviso);
    }
}

/** --------------------
 * Diseño lógico: texto, accion, clase='secundario' --> botonPanel() --> botón accesible con la acción asociada.
 * Entrada: texto, accion, clase='secundario'.
 * Salida: botón accesible con la acción asociada.
 * Descripción: Devuelve b calculado a partir del estado y parámetros actuales.
 * -------------------- */
function botonPanel(texto, accion, clase='secundario') {
    const b=document.createElement('button');b.type='button';b.textContent=texto;b.className=clase;b.addEventListener('click',accion);return b;
}

/** --------------------
 * Diseño lógico: valores --> filaPanel() --> fila sin interpretar HTML del servidor.
 * Entrada: valores.
 * Salida: fila sin interpretar HTML del servidor.
 * Descripción: Devuelve tr calculado a partir del estado y parámetros actuales.
 * -------------------- */
function filaPanel(valores) {
    const tr=document.createElement('tr');for(const valor of valores){const td=tr.insertCell();if(valor instanceof Node)td.append(valor);else td.textContent=valor??'—';}return tr;
}

/** --------------------
 * Diseño lógico: titulo, texto, accion --> confirmarPanel() --> diálogo; solo ejecuta tras la confirmación explícita.
 * Entrada: titulo, texto, accion.
 * Salida: diálogo; solo ejecuta tras la confirmación explícita.
 * Descripción: Devuelve formularioPanel(titulo,[],async()=>{await accion() calculado a partir del estado y parámetros actuales.
 * -------------------- */
function confirmarPanel(titulo, texto, accion) {
    return formularioPanel(titulo,[],async()=>{await accion();}, {}, texto, 'Confirmar');
}

/** --------------------
 * Diseño lógico: titulo, campos, guardar, inicial={}, descripcion='', enviarTexto='Guardar' --> formularioPanel() --> diálogo de formulario reutilizable.
 * Entrada: titulo, campos, guardar, inicial={}, descripcion='', enviarTexto='Guardar'.
 * Salida: diálogo de formulario reutilizable.
 * Descripción: Devuelve d calculado a partir del estado y parámetros actuales.
 * -------------------- */
function formularioPanel(titulo, campos, guardar, inicial={}, descripcion='', enviarTexto='Guardar') {
    const d=document.createElement('dialog'),f=document.createElement('form'),h=document.createElement('h2');h.textContent=titulo;f.append(h);
    if(descripcion)f.append(parrafo(descripcion));
    for(const c of campos){
        const l=document.createElement('label');l.textContent=c.etiqueta;
        const i=document.createElement(c.opciones?'select':'input');i.name=c.nombre;i.id='campo-panel-'+c.nombre;
        if(c.opciones)for(const o of c.opciones){const opt=document.createElement('option');opt.value=o.valor;opt.textContent=o.texto;i.append(opt);}
        else{i.type=c.tipo||'text';if(i.type==='number'){i.min='0';i.max='2147483647';i.step='1';}else i.maxLength=100;}
        i.required=true;i.value=inicial[c.nombre]??c.valor??'';l.append(i);f.append(l);
    }
    const pie=document.createElement('div');pie.className='parque-acciones';
    const cancelar=botonPanel('Cancelar',()=>d.close());const enviar=document.createElement('button');enviar.type='submit';enviar.textContent=enviarTexto;pie.append(cancelar,enviar);f.append(pie);d.append(f);document.body.append(d);
    f.addEventListener('submit',async e=>{e.preventDefault();if(enviar.disabled||!f.reportValidity())return;enviar.disabled=cancelar.disabled=true;
        try{await guardar(Object.fromEntries(new FormData(f)));d.close();}catch(error){mensaje(error.message,true);}finally{enviar.disabled=cancelar.disabled=false;}});
    d.addEventListener('cancel',e=>{if(enviar.disabled)e.preventDefault();});d.addEventListener('close',()=>d.remove(),{once:true});d.showModal();return d;
}

/** --------------------
 * Diseño lógico: consulta,texto --> coincidePanel() --> booleano; búsqueda por nombre sin diferencias de acentos o mayúsculas.
 * Entrada: consulta,texto.
 * Salida: booleano; búsqueda por nombre sin diferencias de acentos o mayúsculas.
 * Descripción: Devuelve normalizar(texto).includes(normalizar(consulta)) calculado a partir del estado y parámetros actuales.
 * -------------------- */
function coincidePanel(consulta,texto) { const normalizar=/** Entrada: texto. Salida: Text. Descripción: Normaliza mayúsculas y acentos para comparar las búsquedas del panel. */ v=>String(v||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();return normalizar(texto).includes(normalizar(consulta)); }
