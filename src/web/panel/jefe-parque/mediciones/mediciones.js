/*
 * Nombre: mediciones.js (jefe de parque)
 * Descripción: Última lectura e historial de ozono del parque.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Consulta la captura más reciente y el historial paginado con filtro de fechas y mapa.
 */
'use strict';

const MedicionesParque = {
    usuario: null,
    consulta: 0,
    periodo: {},
    pagina: 1,
    mapa: null,

    iniciar(usuario) {
        MedicionesParque.usuario = usuario;
        MedicionesParque.mapa = new MapaMediciones(elemento('mapa-historial'));
        elemento('actualizar').addEventListener('click', MedicionesParque.actualizarLectura);
        elemento('form-historial').addEventListener('submit', evento => { evento.preventDefault(); MedicionesParque.aplicarFiltro(); });
        elemento('limpiar-historial').addEventListener('click', () => { elemento('form-historial').reset(); MedicionesParque.aplicarFiltro(); });
        elemento('historial-anterior').addEventListener('click', () => MedicionesParque.cargarHistorial(MedicionesParque.pagina - 1));
        elemento('historial-siguiente').addEventListener('click', () => MedicionesParque.cargarHistorial(MedicionesParque.pagina + 1));
        return Promise.all([MedicionesParque.actualizarLectura(), MedicionesParque.aplicarFiltro()]);
    },

    /** --------------------
     * Diseño lógico: actualizarLectura() -->
     * Descripción: Consulta la captura más reciente y distingue error, ausencia y simulación
     * -------------------- */
    async actualizarLectura() {
        const lectura = elemento('lectura');
        const boton = elemento('actualizar');
        boton.disabled = true;
        lectura.replaceChildren(parrafo('Consultando…'));
        try {
            const datos = await conSesion(() => logica.ultimaMedicion(Sesion.token(), MedicionesParque.usuario.id_parque));
            if (!datos.medicion) {
                lectura.replaceChildren(parrafo('Todavía no hay mediciones en este parque.'));
                return;
            }
            const m = datos.medicion;
            const valor = parrafo(String(m.valor), 'valor');
            const unidad = document.createElement('span');
            unidad.textContent = ` ${m.unidad} de O₃`;
            valor.append(unidad);
            lectura.replaceChildren(valor);
            if (m.simulada) lectura.append(parrafo('Datos de prueba · Lectura simulada', 'simulada'));
            const lista = document.createElement('dl');
            for (const [nombre, texto] of [
                ['Llavero', m.nombre_micro],
                ['Capturada', new Date(m.fecha_hora).toLocaleString('es-ES')],
                ['Recibida', new Date(m.recibida_en).toLocaleString('es-ES')],
                ['Ubicación', `${m.latitud}, ${m.longitud}`],
            ]) {
                const titulo = document.createElement('dt');
                const contenido = document.createElement('dd');
                titulo.textContent = nombre;
                contenido.textContent = texto;
                lista.append(titulo, contenido);
            }
            lectura.append(lista);
        } catch (error) {
            lectura.replaceChildren(parrafo('No se ha podido consultar la última medición. Pulsa Actualizar para reintentar.'));
            mensaje(error.message, true);
        } finally { boton.disabled = false; }
    },

    aplicarFiltro() {
        MedicionesParque.periodo = { desde: elemento('historial-desde').value, hasta: elemento('historial-hasta').value };
        return MedicionesParque.cargarHistorial(1);
    },

    /** --------------------
     * Diseño lógico: pagina: Z --> cargarHistorial() -->
     * Descripción: Página del historial con resumen, tabla y mapa; descarta respuestas de consultas antiguas
     * -------------------- */
    async cargarHistorial(pagina) {
        const consulta = ++MedicionesParque.consulta;
        const aviso = elemento('aviso-historial');
        const mapaAviso = elemento('aviso-mapa-historial');
        const resumenNodo = elemento('resumen-historial');
        const filas = elemento('filas-historial');
        const paginas = elemento('paginas-historial');
        aviso.textContent = 'Consultando mediciones…';
        mapaAviso.textContent = '';
        resumenNodo.textContent = '';
        filas.replaceChildren();
        paginas.hidden = true;
        MedicionesParque.mapa.dibujar([]);
        try {
            const datos = await conSesion(() => logica.historialDelParque(Sesion.token(), { ...MedicionesParque.periodo, pagina }));
            if (consulta !== MedicionesParque.consulta) return;
            if (!datos.resumen.total) {
                aviso.textContent = 'No hay mediciones en el periodo seleccionado.';
                return;
            }
            const numero = new Intl.NumberFormat('es-ES', { maximumFractionDigits: 2 });
            const fecha = new Intl.DateTimeFormat('es-ES', { dateStyle: 'short', timeStyle: 'medium', timeZone: 'Europe/Madrid' });
            const r = datos.resumen;
            aviso.textContent = '';
            resumenNodo.textContent = [
                'Mediciones: ' + numero.format(r.total), 'Media: ' + numero.format(r.media) + ' ppb',
                'Mínima: ' + numero.format(r.minimo) + ' ppb', 'Máxima: ' + numero.format(r.maximo) + ' ppb',
            ].join(' · ');
            for (const m of datos.mediciones) {
                const ubicacion = m.latitud === null || m.longitud === null ? 'Sin ubicación' : m.latitud + ', ' + m.longitud;
                filas.append(filaTabla([fecha.format(new Date(m.fecha_hora)), m.valor + ' ' + m.unidad
                    + (m.simulada ? ' (simulada)' : ''), ubicacion]));
            }
            MedicionesParque.pagina = datos.pagina;
            paginas.hidden = datos.paginas < 2;
            elemento('historial-pagina').textContent = datos.pagina + ' / ' + datos.paginas;
            elemento('historial-anterior').disabled = datos.pagina <= 1;
            elemento('historial-siguiente').disabled = datos.pagina >= datos.paginas;
            MedicionesParque.mapa.dibujar(datos.puntos);
            if (!datos.puntos.length) mapaAviso.textContent = 'Las mediciones de este periodo no tienen ubicación.';
            else if (!window.L) mapaAviso.textContent = 'No se ha podido cargar el mapa.';
            else if (datos.mapa_limitado) mapaAviso.textContent = 'El mapa muestra las 1.500 ubicaciones más recientes. Acorta el periodo para ver más detalle.';
        } catch (error) {
            if (consulta === MedicionesParque.consulta) aviso.textContent = error.message;
        }
    },
};
