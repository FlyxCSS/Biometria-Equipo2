'use strict';

function montarComparacion(parques) {
    const formulario = elemento('form-comparacion');
    const aviso = elemento('aviso-comparacion');
    const lados = ['primero', 'segundo'];
    const botones = formulario.querySelector('button');
    const formato = new Intl.NumberFormat('es-ES', { maximumFractionDigits: 1 });
    const fecha = new Intl.DateTimeFormat('es-ES', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Europe/Madrid' });
    const paneles = lados.map(lado => {
        const panel = document.querySelector('[data-parque-comparado="' + lado + '"]');
        const selector = formulario.elements[lado];
        selector.replaceChildren(new Option(lado === 'primero' ? 'Selecciona un parque' : 'Sin segundo parque', ''),
            ...parques.map(parque => new Option(parque.nombre, parque.id_parque)));
        return { selector, panel, mapa: new MapaMediciones(panel.querySelector('[data-mapa]')) };
    });
    if (!parques.length) {
        botones.disabled = true;
        aviso.textContent = 'Crea un parque para consultar sus mediciones.';
        return;
    }

    function representar({ panel, mapa }, nombre, datos, maximo) {
        panel.hidden = false;
        panel.querySelector('[data-nombre]').textContent = nombre;
        const resumen = datos.resumen;
        const etiquetas = [];
        if (resumen.total) {
            etiquetas.push(resumen.total + ' mediciones', 'Mínima ' + formato.format(resumen.minimo),
                'Media ' + formato.format(resumen.media), 'Máxima ' + formato.format(resumen.maximo) + ' ppb');
        }
        if (datos.simuladas) etiquetas.push(datos.simuladas + ' simuladas');
        if (datos.mapa_limitado) etiquetas.push('Mapa limitado a 1.500 ubicaciones');
        if (datos.serie_limitada) etiquetas.push('Últimos 90 días con datos en el gráfico');
        panel.querySelector('[data-resumen]').textContent = etiquetas.join(' · ') || 'No hay mediciones en el periodo seleccionado.';
        mapa.dibujar(datos.puntos, 'O3', true);
        const grafico = panel.querySelector('[data-grafico]');
        grafico.replaceChildren(...datos.serie.map(dia => {
            const fila = document.createElement('p');
            fila.className = 'organizacion-dia';
            const barra = document.createElement('meter');
            barra.max = maximo;
            barra.value = Number(dia.media);
            barra.setAttribute('aria-label', dia.dia + ': ' + formato.format(dia.media) + ' ppb');
            const valor = document.createElement('span');
            valor.textContent = formato.format(dia.media);
            fila.append(dia.dia, barra, valor);
            return fila;
        }));
        panel.querySelector('[data-lecturas]').replaceChildren(...datos.mediciones.map(medicion => filaTabla([
            fecha.format(new Date(medicion.fecha_hora)), formato.format(medicion.valor) + ' ppb',
            medicion.simulada ? 'Simulada' : 'Registrada'
        ])));
    }

    formulario.addEventListener('submit', async evento => {
        evento.preventDefault();
        const { primero, segundo, desde, hasta } = Object.fromEntries(new FormData(formulario));
        if (primero === segundo || (desde && hasta && desde > hasta)) {
            aviso.textContent = primero === segundo ? 'Selecciona dos parques distintos.' : 'La fecha inicial debe ser anterior o igual a la final.';
            return;
        }
        botones.disabled = true;
        aviso.textContent = 'Consultando mediciones…';
        for (const { panel } of paneles) panel.hidden = true;
        try {
            const seleccion = [primero, segundo].filter(Boolean);
            const respuestas = await Promise.all(seleccion.map(id => conSesion(() =>
                logica.historialDelParque(Sesion.token(), { parques: id, desde, hasta, tipo: 'O3' }))));
            const maximo = Math.max(1, ...respuestas.map(datos => Number(datos.resumen.maximo)));
            respuestas.forEach((datos, indice) => representar(paneles[indice],
                parques.find(parque => String(parque.id_parque) === seleccion[indice]).nombre, datos, maximo));
            aviso.textContent = 'Ozono en ppb. Los gráficos usan la misma escala.';
        } catch (error) {
            aviso.textContent = error.message;
        } finally {
            botones.disabled = false;
        }
    });
    paneles[0].selector.value = parques[0].id_parque;
    if (parques.length > 1) paneles[1].selector.value = parques[1].id_parque;
    formulario.requestSubmit();
}
