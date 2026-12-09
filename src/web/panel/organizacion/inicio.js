/*
 * Nombre: inicio.js (organización)
 * Descripción: Arranque del panel de la organización.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Comprueba la sesión y el rol y carga soporte técnico y asistente.
 */
'use strict';

(async () => {
    const usuario = await exigirPanel(['organizacion']);
    if (!usuario) return;
    prepararCabecera(usuario, 'Panel de la organización');
    elemento('nombre-cuenta').textContent = usuario.nombre;
    elemento('panel-organizacion').hidden = false;
    Asistente.montar(usuario);
    prepararFormularios();

    const dialogo = elemento('dialogo-organizacion');
    const formulario = elemento('form-organizacion');
    const enviar = elemento('dialogo-enviar');
    const cancelar = elemento('dialogo-cancelar');
    const aviso = elemento('dialogo-error');
    const saludo = elemento('saludo').textContent;
    const titulos = { inicio: saludo, parques: 'Parques naturales', llaveros: 'Distribución de llaveros',
        'jefes-parque': 'Jefes de parque', mediciones: 'Estadísticas', soporte: 'Soporte técnico' };
    const vista = document.body.dataset.vista;
    const llamar = (metodo, datos) => conSesion(() => logica[metodo](Sesion.token(), datos));
    let resumen;
    let jefes = [];
    let operacion;
    let soporteCargado = false;

    function fila(valores, accion, etiqueta, ejecutar) {
        const fila = document.createElement('tr');
        for (const valor of valores) {
            const celda = fila.insertCell();
            celda.textContent = valor;
        }
        if (accion) {
            const celda = fila.insertCell();
            if (ejecutar) {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'secundario';
                boton.textContent = accion;
                boton.setAttribute('aria-label', etiqueta);
                boton.addEventListener('click', ejecutar);
                celda.append(boton);
            } else {
                celda.textContent = '—';
            }
        }
        return fila;
    }

    function mostrarParques() {
        const consulta = elemento('buscar-parque').value.trim().toLocaleLowerCase('es');
        const parques = (resumen?.parques || []).filter(p =>
            [p.nombre, p.ubicacion].some(texto => (texto || '').toLocaleLowerCase('es').includes(consulta)));
        elemento('filas-parques').replaceChildren(...parques.map(p => {
            const registro = fila([p.nombre, p.ubicacion || '—', p.cupo_llaveros]);
            if (vista === 'parques') {
                const acciones = registro.insertCell();
                for (const [texto, ejecutar] of [['Editar', () => editarParque(p)], ['Eliminar', () => abrir('', 'Eliminar parque',
                    '¿Quieres eliminar ' + p.nombre + '? Se liberará su cupo.', 'Eliminar parque',
                    () => llamar('eliminarParqueOrganizacion', { id_parque: p.id_parque }))]]) {
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.className = 'secundario';
                    boton.textContent = texto;
                    boton.setAttribute('aria-label', texto + ' ' + p.nombre);
                    boton.addEventListener('click', ejecutar);
                    acciones.append(boton);
                }
            }
            return registro;
        }));
        const vacio = elemento('sin-parques');
        vacio.hidden = parques.length !== 0 || !resumen;
        vacio.textContent = consulta ? 'No hay parques que coincidan con la búsqueda.' : 'Todavía no hay parques registrados.';
    }

    function abrir(campos, titulo, detalle, accion, guardar) {
        formulario.reset();
        for (const grupo of formulario.querySelectorAll('fieldset')) {
            grupo.hidden = grupo.id !== 'campos-' + campos;
            grupo.disabled = grupo.hidden;
        }
        elemento('dialogo-titulo').textContent = titulo;
        elemento('dialogo-detalle').textContent = detalle;
        elemento('dialogo-detalle').hidden = !detalle;
        aviso.hidden = true;
        enviar.textContent = accion;
        operacion = guardar;
        dialogo.showModal();
        formulario.querySelector('fieldset:not([hidden]) input, fieldset:not([hidden]) select')?.focus();
    }

    function editarCupo(parque) {
        abrir('cupo', 'Editar cupo · ' + parque.nombre,
            'Llaveros asignados al parque: ' + parque.asignados + '. Disponibles para distribuir: ' + resumen.disponibles + '.',
            'Guardar cupo', campos => llamar('cambiarCupoOrganizacion', {
                id_parque: parque.id_parque, cupo_llaveros: Number(campos.cupo_llaveros)
            }));
        elemento('campos-cupo').querySelector('input').value = parque.cupo_llaveros;
    }

    function editarParque(parque = null) {
        abrir('parque', parque ? 'Editar parque' : 'Crear parque', '', parque ? 'Guardar cambios' : 'Crear parque', datos => {
            const campos = { ...datos, cupo_llaveros: Number(datos.cupo_llaveros) };
            return parque ? llamar('actualizarParqueOrganizacion', { ...campos, id_parque: parque.id_parque })
                : llamar('crearParqueOrganizacion', campos);
        });
        const campos = elemento('campos-parque');
        campos.querySelector('[name="nombre"]').value = parque?.nombre ?? '';
        campos.querySelector('[name="ubicacion"]').value = parque?.ubicacion ?? '';
        campos.querySelector('[name="cupo_llaveros"]').value = parque?.cupo_llaveros ?? 0;
        elemento('disponibles-alta').textContent = resumen.disponibles;
    }

    function mostrarDatos() {
        mostrarParques();
        elemento('parque').textContent = resumen.organizacion;
        for (const campo of ['contratados', 'distribuidos', 'disponibles']) elemento(campo).textContent = resumen[campo];
        elemento('filas-llaveros').replaceChildren(...resumen.parques.map(p =>
            fila([p.nombre, p.cupo_llaveros, p.asignados, p.disponibles], 'Editar cupo', 'Editar cupo de ' + p.nombre, () => editarCupo(p))));
        elemento('sin-llaveros').hidden = resumen.parques.length !== 0;
        elemento('filas-jefes').replaceChildren(...jefes.map(j => fila(
            [j.nombre, j.email, j.parque, Number(j.activo) ? 'Activa' : 'Inactiva'], 'Desactivar', 'Desactivar cuenta de ' + j.nombre,
            Number(j.activo) ? () => abrir('', 'Desactivar cuenta', '¿Quieres desactivar la cuenta de ' + j.nombre + '?',
                'Desactivar cuenta', () => llamar('desactivarJefeParqueOrganizacion', { id_usuario: Number(j.id_usuario) })) : null)));
        elemento('sin-jefes').hidden = jefes.length !== 0;
        elemento('crear-jefe').disabled = resumen.parques.length === 0;
        const selector = formulario.querySelector('select');
        selector.replaceChildren(new Option('Selecciona un parque', ''),
            ...resumen.parques.map(p => new Option(p.nombre, p.id_parque)));
    }

    async function cargar() {
        const carga = elemento('carga-organizacion');
        carga.hidden = false;
        try {
            const [parques, responsables] = await Promise.all([llamar('parquesOrganizacion'), llamar('jefesParqueOrganizacion')]);
            resumen = parques;
            jefes = responsables.jefes;
            mostrarDatos();
            if (vista === 'mediciones') montarComparacion(resumen.parques);
        } catch (error) {
            mensaje(error.message, true);
        } finally {
            carga.hidden = true;
            navegar();
        }
    }

    function navegar() {
        elemento('saludo').textContent = titulos[vista];
        elemento('contadores').hidden = !resumen || !['inicio', 'llaveros'].includes(vista);
        elemento('lista-parques').hidden = !resumen || !['inicio', 'parques'].includes(vista);
        elemento('lista-llaveros').hidden = !resumen || vista !== 'llaveros';
        elemento('lista-jefes').hidden = !resumen || vista !== 'jefes-parque';
        elemento('crear-parque').hidden = !resumen || !['inicio', 'parques'].includes(vista);
        elemento('crear-jefe').hidden = !resumen || vista !== 'jefes-parque';
        elemento('soporte').hidden = vista !== 'soporte';
        if (vista === 'soporte' && !soporteCargado) {
            soporteCargado = true;
            Soporte.montar(elemento('soporte'), false).catch(error => {
                soporteCargado = false;
                mensaje(error.message, true);
            });
        }
    }

    elemento('buscar-parque').addEventListener('input', mostrarParques);
    elemento('crear-parque').addEventListener('click', () => editarParque());
    elemento('crear-jefe').addEventListener('click', () =>
        abrir('jefe', 'Crear jefe de parque', 'La persona recibirá un enlace para configurar su contraseña.', 'Crear cuenta',
            datos => llamar('crearJefeParqueOrganizacion', { ...datos, id_parque: Number(datos.id_parque) })));
    cancelar.addEventListener('click', () => dialogo.close());
    dialogo.addEventListener('cancel', evento => { if (enviar.disabled) evento.preventDefault(); });
    formulario.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (enviar.disabled || !formulario.reportValidity()) return;
        const campos = Object.fromEntries(new FormData(formulario));
        aviso.hidden = true;
        enviar.disabled = cancelar.disabled = true;
        try {
            const resultado = await operacion(campos);
            dialogo.close();
            mensaje(resultado.mensaje);
            await cargar();
        } catch (error) {
            aviso.textContent = [error.message, ...Object.values(error.campos || {})].join(' ');
            aviso.hidden = false;
        } finally {
            enviar.disabled = cancelar.disabled = false;
        }
    });
    await cargar();
})();
