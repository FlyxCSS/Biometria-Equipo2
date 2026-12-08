/* HU-01/02. Panel admin: datos reales, estados y diálogos. */
'use strict';
const Admin = {
    organizaciones: [], llaveros: [], resumen: {},
    vista: document.body.dataset.vista,
    async cargar() {
        const boton = elemento('actualizar-admin');
        if (boton.disabled) return;
        boton.disabled = true;
        elemento('listado-admin').setAttribute('aria-busy', 'true');
        elemento('aviso-listado').textContent = 'Cargando datos…';
        try {
            const [datos, inventario] = await Promise.all([
                conSesion(() => logica.organizacionesAdmin(Sesion.token())),
                Admin.vista === 'llaveros' ? conSesion(() => logica.llaverosAdmin(Sesion.token())) : Promise.resolve({llaveros: []}),
            ]);
            Object.assign(Admin, datos, inventario);
            if (Admin.vista === 'llaveros') LlaverosAdmin.actualizarSelectores();
            Admin.mostrar();
            elemento('nuevo-registro').disabled = false;
            mensaje('');
        } catch (error) {
            elemento('aviso-listado').textContent = 'No se pudieron actualizar los datos. Pulsa Actualizar para reintentar.';
            mensaje(error.message, true);
        } finally {
            boton.disabled = false;
            elemento('listado-admin').setAttribute('aria-busy', 'false');
        }
    },
    mostrar() { Admin.vista === 'llaveros' ? LlaverosAdmin.mostrar() : OrganizacionesAdmin.mostrar(); },
    metrica(clave, valor, nota = '') {
        if (elemento('metrica-' + clave)) elemento('metrica-' + clave).textContent = String(valor);
        if (elemento('nota-' + clave)) elemento('nota-' + clave).textContent = nota;
    },
    fila(valores) {
        const tr = document.createElement('tr');
        for (const valor of valores) { const td = document.createElement('td'); valor instanceof Node ? td.append(valor) : td.textContent = String(valor); tr.append(td); }
        return tr;
    },
    estado(activo) { const s = document.createElement('span'); s.className = 'parque-badge' + (activo ? '' : ' inactivo'); s.textContent = activo ? 'Activo' : 'Inactivo'; return s; },
    ficha(titulo, valores) {
        const b = document.createElement('button'); b.type = 'button'; b.className = 'parque-texto-boton'; b.textContent = 'Ver ficha →';
        b.setAttribute('aria-label', 'Ver ficha de ' + titulo);
        b.addEventListener('click', () => {
            elemento('titulo-detalle').textContent = titulo;
            const dl = document.createElement('dl');
            for (const [etiqueta, valor] of Object.entries(valores)) { const dt = document.createElement('dt'), dd = document.createElement('dd'); dt.textContent = etiqueta; dd.textContent = String(valor); dl.append(dt, dd); }
            elemento('contenido-detalle').replaceChildren(dl); elemento('detalle-admin').showModal();
        }); return b;
    },
    exito(titulo, texto) { elemento('titulo-exito').textContent = titulo; elemento('texto-exito').textContent = texto; elemento('exito-admin').showModal(); },
    /** Cierra el alta antes de refrescar: un fallo de lectura no invita a repetirla. */
    async registrar(evento, operacion) {
        evento.preventDefault();
        const formulario = evento.currentTarget, dialogo = formulario.closest('dialog');
        if (formulario.dataset.enviando) return;
        await ejecutarFormularioAdmin(evento, async () => {
            validarFormularioAdmin(formulario);
            formulario.dataset.enviando = 'true';
            dialogo.querySelectorAll('[data-cerrar]').forEach(b => b.disabled = true);
            try {
                const resultado = await operacion(new FormData(formulario));
                dialogo.close(); formulario.reset(); ocultarContrasenas(formulario);
                Admin.exito('Registro completado', resultado.mensaje);
                await Admin.cargar();
            } finally {
                delete formulario.dataset.enviando;
                dialogo.querySelectorAll('[data-cerrar]').forEach(b => b.disabled = false);
            }
        });
    },
};

function limpiarErroresAdmin(formulario) {
    for (const campo of formulario.querySelectorAll('[aria-invalid]')) {
        campo.removeAttribute('aria-invalid');
        campo.removeAttribute('aria-describedby');
    }
    for (const aviso of formulario.querySelectorAll('[data-error-campo]')) { aviso.textContent = ''; aviso.hidden = true; }
    mensaje('', false, `aviso-${formulario.id}`);
}

async function ejecutarFormularioAdmin(evento, operacion) {
    evento.preventDefault();
    const formulario = evento.currentTarget, boton = formulario.querySelector('button[type="submit"]');
    if (boton.disabled) return;
    boton.disabled = true;
    limpiarErroresAdmin(formulario);
    try { await operacion(); }
    catch (error) {
        for (const campo of formulario.querySelectorAll('input, select')) {
            const texto = error.campos?.[campo.name];
            if (!texto) continue;
            campo.setAttribute('aria-invalid', 'true');
            const detalle = formulario.querySelector(`[data-error-campo="${campo.name}"]`);
            if (detalle) { detalle.textContent = texto; detalle.hidden = false; campo.setAttribute('aria-describedby', detalle.id); }
        }
        mensaje(error.message, true, `aviso-${formulario.id}`);
    } finally { boton.disabled = false; }
}

function validarFormularioAdmin(formulario) {
    const campos = {};
    for (const campo of formulario.querySelectorAll('input, select')) {
        if (!campo.value.trim()) campos[campo.name] = 'Este campo es obligatorio.';
        else if (!campo.checkValidity()) campos[campo.name] = campo.type === 'email' ? 'Introduce un correo electrónico válido.' : campo.type === 'number' ? 'Introduce un entero entre 0 y 2147483647.' : 'Revisa el formato y la longitud de este campo.';
    }
    const clave = formulario.elements.namedItem('contrasena_inicial');
    if (clave) { const problema = problemaContrasena(clave.value, formulario.elements.namedItem('correo_responsable').value); if (problema) campos.contrasena_inicial = problema; }
    if (Object.keys(campos).length) { const e = new Error('Revisa los campos indicados.'); e.campos = campos; throw e; }
}

function prepararRequisitosAdmin() {
    const campo = document.querySelector('#form-organizacion [data-requisitos-contrasena]');
    if (!campo || campo.dataset.requisitosPreparados) return;
    campo.dataset.requisitosPreparados = 'true';
    const lista = document.createElement('ul'); lista.id = campo.id + '-requisitos'; lista.className = 'requisitos-contrasena';
    campo.setAttribute('aria-describedby', lista.id);
    const reglas = [
        ['Al menos 12 caracteres', v => Array.from(v).length >= 12],
        ['Una letra mayúscula', v => /\p{Lu}/u.test(v)], ['Una letra minúscula', v => /\p{Ll}/u.test(v)],
        ['Un número', v => /\d/.test(v)], ['Un carácter especial', v => /[^\p{L}\p{N}\s\p{C}]/u.test(v)],
        ['Hasta 72 bytes, sin caracteres nulos', v => new TextEncoder().encode(v).length <= 72 && !v.includes('\0')],
    ];
    const nodos = reglas.map(() => { const li = document.createElement('li'); lista.append(li); return li; });
    const actualizar = () => reglas.forEach(([texto, cumple], i) => { const ok = cumple(campo.value); nodos[i].textContent = (ok ? '✓ ' : '○ ') + texto; nodos[i].classList.toggle('cumple', ok); });
    campo.closest('.campo-contrasena').after(lista); campo.addEventListener('input', actualizar); actualizar();
}

(async () => {
    elemento('reintentar-sesion').addEventListener('click', () => location.reload());
    const usuario = await exigirPanel(['proveedor']);
    if (!usuario) { elemento('cargando-admin').textContent = 'No se ha podido comprobar la sesión.'; elemento('reintentar-sesion').hidden = false; return; }
    elemento('cargando-admin').hidden = true; elemento('panel-admin').hidden = false;
    elemento('nombre-cuenta').textContent = usuario.nombre;
    if (Admin.vista === 'inicio') elemento('saludo').textContent = `Hola, ${usuario.nombre}`;
    elemento('salir').addEventListener('click', cerrarSesion);
    Asistente.montar(usuario);
    for (const boton of document.querySelectorAll('[data-abrir]')) boton.addEventListener('click', () => {
        if (Admin.vista === 'llaveros') LlaverosAdmin.prepararAlta();
        elemento(boton.dataset.abrir).showModal();
    });
    for (const boton of document.querySelectorAll('[data-cerrar]')) boton.addEventListener('click', () => boton.closest('dialog').close());
    for (const dialogo of document.querySelectorAll('dialog')) {
        dialogo.addEventListener('cancel', e => { if (dialogo.querySelector('[data-enviando]')) e.preventDefault(); });
        dialogo.addEventListener('close', () => { const f = dialogo.querySelector('form'); if (f) { f.reset(); ocultarContrasenas(f); limpiarErroresAdmin(f); } });
    }
    if (Admin.vista === 'soporte') { await Soporte.montar(elemento('soporte'), true); prepararFormularios(); return; }
    prepararFormularios();
    prepararRequisitosAdmin();
    elemento('buscar-admin').addEventListener('input', Admin.mostrar);
    elemento('actualizar-admin').addEventListener('click', Admin.cargar);
    if (Admin.vista === 'llaveros') LlaverosAdmin.iniciar(); else OrganizacionesAdmin.iniciar();
    await Admin.cargar();
})();
