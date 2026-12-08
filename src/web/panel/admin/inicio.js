/* Panel del administrador: inventario y altas desde datos reales. */
'use strict';
let datosAdmin = { organizaciones: [], llaveros: [], parques: [] };
const normalizar = v => String(v ?? '').toLocaleLowerCase('es');

function opciones(select, filas, etiqueta, clave) {
    const previo = select.value;
    select.replaceChildren(new Option(etiqueta, ''));
    filas.forEach(f => select.add(new Option(f.nombre, f[clave])));
    if ([...select.options].some(o => o.value === previo)) select.value = previo;
}
function actualizarParques() {
    opciones(elemento('parque-llavero'), datosAdmin.parques.filter(p => String(p.id_organizacion) === elemento('organizacion-llavero').value), 'Selecciona un parque', 'id_parque');
}
function pintarAdmin() {
    const orgs = datosAdmin.organizaciones, llaveros = datosAdmin.llaveros;
    const suma = campo => orgs.reduce((n, o) => n + Number(o[campo]), 0);
    const contratados = suma('llaveros_contratados'), registrados = suma('llaveros_registrados');
    Object.entries({ 'total-organizaciones': orgs.length, 'activas-organizaciones': orgs.filter(o => o.estado === 'activo').length,
        'total-contratados': contratados, 'total-registrados': registrados, 'total-pendientes': Math.max(0, contratados - registrados) })
        .forEach(([id, n]) => elemento(id).textContent = n.toLocaleString('es'));
    const visiblesOrg = orgs.filter(o => normalizar(`${o.id_organizacion} ${o.nombre} ${o.email_contacto}`).includes(normalizar(elemento('buscar-organizaciones').value)));
    const tbodyOrg = elemento('filas-organizaciones'); tbodyOrg.replaceChildren();
    visiblesOrg.forEach(o => { const tr = tbodyOrg.insertRow();
        [o.id_organizacion, o.nombre, o.email_contacto, o.estado, o.llaveros_registrados, o.llaveros_contratados]
            .forEach(v => tr.insertCell().textContent = v); });
    elemento('vacio-organizaciones').hidden = visiblesOrg.length > 0;
    const filtro = elemento('filtrar-organizacion').value;
    const visiblesLlavero = llaveros.filter(l => (!filtro || String(l.id_organizacion) === filtro)
        && normalizar(`${l.id_llavero} ${l.identificador_ble}`).includes(normalizar(elemento('buscar-llaveros').value)));
    const tbodyLlavero = elemento('filas-llaveros'); tbodyLlavero.replaceChildren();
    visiblesLlavero.forEach(l => { const tr = tbodyLlavero.insertRow();
        [l.id_llavero, l.identificador_ble, l.organizacion, l.parque, Number(l.estado) ? 'Activo' : 'Inactivo']
            .forEach(v => tr.insertCell().textContent = v); });
    elemento('vacio-llaveros').hidden = visiblesLlavero.length > 0;
    opciones(elemento('filtrar-organizacion'), orgs, 'Todas las organizaciones', 'id_organizacion');
    opciones(elemento('organizacion-llavero'), orgs.filter(o => o.estado === 'activo'), 'Selecciona una organización', 'id_organizacion');
    actualizarParques();
}
async function cargarAdmin() { datosAdmin = await conSesion(() => logica.inventarioAdministrador(Sesion.token())); pintarAdmin(); }
function errorCampo(form, campo, texto) {
    const control = form.elements.namedItem(campo), salida = form.querySelector(`[data-error="${campo}"]`);
    if (salida) salida.textContent = texto;
    if (control) control.setAttribute('aria-invalid', texto ? 'true' : 'false');
}
async function enviarAdmin(evento, tipo) {
    evento.preventDefault(); const form = evento.currentTarget, aviso = form.querySelector('[role="alert"]'); aviso.textContent = '';
    let valido = true;
    for (const control of [...form.elements].filter(c => c.name)) {
        errorCampo(form, control.name, '');
        if (!control.checkValidity()) { errorCampo(form, control.name, control.validity.valueMissing ? 'Este campo es obligatorio.' : 'Introduce un valor válido.'); valido = false; }
    }
    if (tipo === 'organizacion' && valido) {
        const problema = problemaContrasena(form.elements.namedItem('contrasena_inicial').value, form.elements.namedItem('correo_responsable').value);
        if (problema) { errorCampo(form, 'contrasena_inicial', problema); valido = false; }
    }
    if (!valido) return;
    const boton = form.querySelector('[type="submit"]'); boton.disabled = true;
    try {
        const datos = Object.fromEntries(new FormData(form));
        if (tipo === 'organizacion') datos.llaveros_contratados = Number(datos.llaveros_contratados);
        else { datos.id_organizacion = Number(datos.id_organizacion); datos.id_parque = Number(datos.id_parque); }
        const respuesta = await conSesion(() => tipo === 'organizacion' ? logica.registrarOrganizacion(Sesion.token(), datos)
            : logica.registrarLlaveroAdministrador(Sesion.token(), datos));
        form.closest('dialog').close(); form.reset();
        try { await cargarAdmin(); } catch (error) { mensaje('Registro completado. No se pudo actualizar el listado: ' + error.message, true); }
        elemento('texto-exito').textContent = respuesta.mensaje; elemento('exito-admin').showModal();
    } catch (error) {
        aviso.textContent = error.message || 'No se ha podido completar el registro.';
        Object.entries(error.campos || {}).forEach(([campo, texto]) => errorCampo(form, campo, texto));
    } finally { boton.disabled = false; }
}
(async () => {
    const usuario = await exigirPanel(['proveedor']); if (!usuario) return;
    elemento('cargando-admin').hidden = true; elemento('panel-admin').hidden = false;
    prepararCabecera(usuario, 'Administrador de SENDA'); elemento('nombre-cuenta').textContent = usuario.nombre;
    document.querySelectorAll('[data-abrir]').forEach(b => b.addEventListener('click', () => elemento(b.dataset.abrir).showModal()));
    document.querySelectorAll('[data-cerrar]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
    for (const id of ['form-organizacion', 'form-llavero']) {
        const form = elemento(id), aviso = document.createElement('p'); aviso.setAttribute('role', 'alert'); form.prepend(aviso);
        form.addEventListener('submit', e => enviarAdmin(e, id === 'form-organizacion' ? 'organizacion' : 'llavero'));
    }
    elemento('organizacion-llavero').addEventListener('change', actualizarParques);
    ['buscar-organizaciones', 'buscar-llaveros'].forEach(id => elemento(id).addEventListener('input', pintarAdmin));
    elemento('filtrar-organizacion').addEventListener('change', pintarAdmin);
    const activarSeccion = () => {
        const seccion = location.hash.slice(1) || 'inicio';
        document.querySelectorAll('.parque-sidebar nav a').forEach(a => {
            if (a.getAttribute('href')?.endsWith('#' + seccion)) a.setAttribute('aria-current', 'page');
            else a.removeAttribute('aria-current');
        });
    };
    window.addEventListener('hashchange', activarSeccion); activarSeccion();
    try { await cargarAdmin(); } catch (error) { mensaje(error.message, true); }
    prepararFormularios(); Asistente.montar(usuario);
    try { await Soporte.montar(elemento('soporte'), true); prepararFormularios(); }
    catch (error) { mensaje('No se pudo cargar el soporte: ' + error.message, true); }
})();
