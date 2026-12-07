'use strict';

const MedicionesParque = {
    consulta: 0,
    pagina: 1,
    mapa: null,
    filtros: {},

    iniciar() {
        const contenedor = elemento('mapa-historial');
        if (contenedor) MedicionesParque.mapa = new MapaMediciones(contenedor);
        if (vistaParque === 'inicio') {
            MedicionesParque.cargarInicio();
            return;
        }
        const form = elemento('form-historial');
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

    consultar(filtros) {
        return conSesion(() => logica.historialDelParque(Sesion.token(), filtros));
    },

    async cargarInicio() {
        const aviso = elemento('aviso-recientes');
        try {
            const [ozono, recientes] = await Promise.all([
                MedicionesParque.consultar({ tipo: 'O3' }),
                MedicionesParque.consultar({ tipo: 'todos' }),
            ]);
            const ultima = ozono.mediciones[0];
            metricaParque('ozono', ultima ? valorParque(ultima.valor, ultima.unidad) : '—',
                ultima ? fechaParque.format(new Date(ultima.fecha_hora)) + (ultima.simulada ? ' · Simulada' : '') : 'Sin mediciones');
            MedicionesParque.mostrarMapa(ozono, 'O3');
            const lista = elemento('ultimas-mediciones');
            for (const medicion of recientes.mediciones.slice(0, 3)) {
                const fila = document.createElement('li');
                const texto = document.createElement('div');
                const hora = document.createElement('strong');
                hora.textContent = horaParque.format(new Date(medicion.fecha_hora));
                const llave = document.createElement('small');
                llave.textContent = 'Llavero ' + medicion.llavero + (medicion.simulada ? ' · Simulada' : '');
                texto.append(hora, llave);
                fila.append(texto, chapaParque(valorParque(medicion.valor, medicion.unidad)));
                lista.append(fila);
            }
            aviso.textContent = lista.childElementCount ? '' : 'Todavía no hay mediciones.';
        } catch (error) {
            aviso.textContent = error.message;
            elemento('aviso-mapa-historial').textContent = error.message;
        }
    },

    aplicarFiltro() {
        MedicionesParque.filtros = Object.fromEntries(new FormData(elemento('form-historial')));
        return MedicionesParque.cargar(1);
    },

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

    mostrarMapa(datos, tipo) {
        const aviso = elemento('aviso-mapa-historial');
        const leyenda = elemento('leyenda-mapa');
        const temperatura = tipo === 'TEMPERATURA';
        MedicionesParque.mapa.dibujar(datos.puntos, tipo, true);
        leyenda.hidden = !datos.puntos.length || !window.L;
        leyenda.classList.toggle('temperatura', temperatura);
        elemento('titulo-leyenda').textContent = temperatura ? 'Temperatura · °C' : 'Concentración de ozono · ppb';
        elemento('valores-leyenda').textContent = temperatura ? '<0 · 0–15 · 15–30 · 30+' : '0 · 40 · 60 · 90 · 120+';
        aviso.textContent = !datos.resumen.total ? 'No hay mediciones en el periodo seleccionado.'
            : !datos.puntos.length ? 'Las mediciones de este periodo no tienen ubicación GPS.'
            : !window.L ? 'No se ha podido cargar el mapa.'
            : datos.mapa_limitado ? 'El mapa muestra las 1.500 ubicaciones más recientes.' : '';
        aviso.hidden = !aviso.textContent;
    },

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