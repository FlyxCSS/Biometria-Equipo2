/*
 * Nombre: mediciones.js
 * Descripción: Coordina los filtros y datos ambientales del panel del jefe de parque.
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Fecha: 07/12/2026
 * Aportación: Integra mapa compartido, indicador orientativo y estadísticas del periodo.
 */
'use strict';

const MedicionesParque = {
    consulta: 0,
    pagina: 1,
    mapa: null,
    filtros: {},

    /** --------------------
     * Diseño lógico: ninguna --> iniciar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Ninguna; conecta eventos y carga datos.
     * -------------------- */
    iniciar() {
        const contenedor = elemento('mapa-historial');
        if (contenedor) MedicionesParque.mapa = new MapaMediciones(contenedor);
        if (vistaParque === 'inicio') {
            MedicionesParque.cargarInicio();
            return;
        }
        const form = elemento('form-historial');
        const hoy = fechaLocalMapa();
        elemento('historial-desde').value = fechaInicioMapa();
        elemento('historial-hasta').value = hoy;
        form.addEventListener('submit', evento => { evento.preventDefault(); MedicionesParque.aplicarFiltro(); });
        elemento('limpiar-historial').addEventListener('click', () => { form.reset(); MedicionesParque.aplicarFiltro(); });
        for (const boton of document.querySelectorAll('[data-tipo-mapa]')) {
            boton.addEventListener('click', () => {
                elemento('historial-tipo').value = boton.dataset.tipoMapa;
                MedicionesParque.aplicarFiltro();
            });
        }
        if (vistaParque === 'historial') {
            elemento('historial-anterior').addEventListener('click', () => MedicionesParque.cargar(MedicionesParque.pagina - 1));
            elemento('historial-siguiente').addEventListener('click', () => MedicionesParque.cargar(MedicionesParque.pagina + 1));
        }
        MedicionesParque.aplicarFiltro();
    },

    /** --------------------
     * Diseño lógico: filtros --> consultar() --> promesa de datos autenticados del servidor.
     * Entrada: filtros.
     * Salida: promesa de datos autenticados del servidor.
     * Descripción: Promesa de datos autenticados del servidor.
     * -------------------- */
    consultar(filtros) {
        return conSesion(() => logica.historialDelParque(Sesion.token(), filtros));
    },

    /** --------------------
     * Diseño lógico: ninguna --> cargarInicio() --> Promesa sin valor de retorno.
     * Entrada: ninguna.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Promesa; carga mapa de los últimos tres meses y actividad reciente.
     * -------------------- */
    async cargarInicio() {
        const aviso = elemento('aviso-recientes');
        MedicionesParque.filtros = { desde: fechaInicioMapa(), hasta: fechaLocalMapa() };
        try {
            const ozono=await MedicionesParque.consultar({tipo:'O3',...MedicionesParque.filtros});
            const ultima = ozono.mediciones[0];
            metricaParque('ozono', ultima ? valorParque(ultima.valor, ultima.unidad) : '—',
                ultima ? fechaParque.format(new Date(ultima.fecha_hora)) + (ultima.simulada ? ' · Simulada' : '') : 'Sin mediciones');
            MedicionesParque.mostrarMapa(ozono, 'O3');
            dibujarGraficoPanel(elemento('grafico-parque'),ozono.serie,'ppb');
            aviso.textContent=ozono.simuladas?'Incluye mediciones simuladas.':'';
        } catch (error) {
            aviso.textContent = error.message;
            elemento('aviso-mapa-historial').textContent = error.message;
        }
    },

    /** --------------------
     * Diseño lógico: ninguna --> aplicarFiltro() --> promesa; reinicia la paginación.
     * Entrada: ninguna.
     * Salida: promesa; reinicia la paginación.
     * Descripción: Devuelve MedicionesParque.cargar(1) calculado a partir del estado y parámetros actuales.
     * -------------------- */
    aplicarFiltro() {
        MedicionesParque.filtros = Object.fromEntries(new FormData(elemento('form-historial')));
        return MedicionesParque.cargar(1);
    },

    /** --------------------
     * Diseño lógico: pagina --> cargar() --> Promesa sin valor de retorno.
     * Entrada: pagina.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Promesa; descarta respuestas obsoletas.
     * -------------------- */
    async cargar(pagina) {
        const consulta = ++MedicionesParque.consulta;
        const tipo = MedicionesParque.filtros.tipo;
        const aviso = elemento('aviso-historial') ?? elemento('aviso-mapa-historial');
        if (vistaParque === 'mapa') {
            elemento('titulo-mapa').textContent = tipo === 'O3' ? 'Distribución de ozono' : 'Distribución de temperatura';
            for (const boton of document.querySelectorAll('[data-tipo-mapa]')) {
                boton.setAttribute('aria-pressed', String(boton.dataset.tipoMapa === tipo));
            }
            MedicionesParque.mapa.dibujar([]);
            actualizarResumenAmbiental(document.querySelector('.senda-ambiental'), null, tipo);
            elemento('leyenda-mapa').hidden = true;
        } else {
            elemento('filas-historial').replaceChildren();
            elemento('resumen-historial').textContent = '';
            elemento('paginas-historial').hidden = true;
        }
        aviso.hidden = false;
        aviso.textContent = 'Consultando mediciones…';
        try {
            const datos = await MedicionesParque.consultar({ ...MedicionesParque.filtros, pagina });
            if (consulta !== MedicionesParque.consulta) return;
            if (vistaParque === 'mapa') MedicionesParque.mostrarMapa(datos, tipo);
            else MedicionesParque.mostrarHistorial(datos, tipo);
        } catch (error) {
            if (consulta === MedicionesParque.consulta) aviso.textContent = error.message;
        }
    },

    /** --------------------
     * Diseño lógico: datos, tipo --> mostrarMapa() --> Ninguna (sin valor de retorno).
     * Entrada: datos, tipo.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Ninguna; actualiza mapa, calidad y avisos.
     * -------------------- */
    mostrarMapa(datos, tipo) {
        const aviso = elemento('aviso-mapa-historial');
        const leyenda = elemento('leyenda-mapa');
        const temperatura = tipo === 'TEMPERATURA';
        const cobertura = MedicionesParque.mapa.dibujar(datos.puntos, tipo, true);
        actualizarResumenAmbiental(document.querySelector('.senda-ambiental'), datos, tipo, MedicionesParque.filtros);
        leyenda.hidden = !datos.puntos.length || !window.L;
        leyenda.classList.toggle('temperatura', temperatura);
        elemento('titulo-leyenda').textContent = temperatura ? 'Temperatura · °C' : 'Concentración de ozono · ppb';
        elemento('valores-leyenda').textContent = temperatura ? '<0 · 0–15 · 15–30 · 30+' : '0 · 45 · 75 · 120+';
        aviso.textContent = !datos.resumen.total ? 'No hay mediciones en el periodo seleccionado.'
            : !datos.puntos.length ? 'Las mediciones de este periodo no tienen ubicación GPS.'
            : !window.L ? 'No se ha podido cargar el mapa.'
            : [!cobertura ? '' : '',
                datos.mapa_limitado ? 'El mapa muestra las 1.500 ubicaciones más recientes.' : ''].filter(Boolean).join(' ');
        aviso.hidden = !aviso.textContent;
    },

    /** --------------------
     * Diseño lógico: datos, tipo --> mostrarHistorial() --> Ninguna (sin valor de retorno).
     * Entrada: datos, tipo.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Ninguna; representa filas y paginación.
     * -------------------- */
    mostrarHistorial(datos, tipo) {
        MedicionesParque.pagina = datos.pagina;
        const filas = elemento('filas-historial');
        const resumen = datos.resumen;
        elemento('aviso-historial').textContent = resumen.total ? '' : 'No hay mediciones en el periodo seleccionado.';
        const unidad = tipo === 'TEMPERATURA' ? 'C' : 'ppb';
        elemento('resumen-historial').textContent = !resumen.total ? '' : [
            numeroParque.format(resumen.total) + ' mediciones',
            ...(tipo === 'todos' ? [] : ['Media ' + valorParque(resumen.media, unidad),
                'Mínima ' + valorParque(resumen.minimo, unidad), 'Máxima ' + valorParque(resumen.maximo, unidad)]),
        ].join(' · ');
        for (const medicion of datos.mediciones) {
            const captura = fechaParque.format(new Date(medicion.fecha_hora));
            const etiqueta = medicion.tipo === 'TEMPERATURA' ? 'Temperatura' : 'O₃';
            const valor = valorParque(medicion.valor, medicion.unidad);
            const gps = medicion.latitud === null || medicion.longitud === null ? 'No disponible'
                : medicion.latitud + ', ' + medicion.longitud;
            const boton = accionParque('Ver detalle', () => dialogoParque('Detalle de medición', [
                parrafo(valor, 'valor'),
                parrafo(etiqueta + ' · ' + captura),
                parrafo('Llavero ' + medicion.llavero + (medicion.trabajador ? ' · ' + medicion.trabajador : '')),
                parrafo('Ubicación GPS: ' + gps),
                ...(medicion.simulada ? [parrafo('Medición simulada', 'parque-nota')] : []),
            ]));
            filas.append(filaTabla([captura, etiqueta, valor + (medicion.simulada ? ' · Simulada' : ''), medicion.llavero, gps, boton]));
        }
        elemento('paginas-historial').hidden = datos.paginas < 2;
        elemento('historial-pagina').textContent = datos.pagina + ' / ' + datos.paginas;
        elemento('historial-anterior').disabled = datos.pagina <= 1;
        elemento('historial-siguiente').disabled = datos.pagina >= datos.paginas;
    },
};
