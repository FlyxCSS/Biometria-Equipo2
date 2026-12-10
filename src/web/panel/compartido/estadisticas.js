/*
 * Nombre: estadisticas.js
 * Descripción: Presenta estadísticas, gráficos y mapas de parques autorizados sin duplicar la lógica del servidor.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Filtros, comparación, calidad del aire, gráficos y exportaciones reutilizables por parque.
 */
'use strict';

/** --------------------
 * Diseño lógico: destino,valor,periodo='' --> dibujarCalidadPanel() --> Ninguna (sin valor de retorno).
 * Entrada: destino,valor,periodo=''.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Indicador orientativo de O3 con texto y color accesibles.
 * -------------------- */
function dibujarCalidadPanel(destino,valor,periodo='') {
    const nivel=nivelOzono(valor),texto=valor===null?'Sin datos':nivel==='buena'?'Buena':nivel==='moderada'?'Media':'Mala';
    const c=document.createElement('div');c.className='calidad-ozono';c.dataset.nivel=nivel;
    const titulo=document.createElement('strong');titulo.className='titulo-calidad';titulo.append('Calidad del aire: ');
    const estado=document.createElement('span');estado.dataset.nivel='';estado.textContent=texto;titulo.append(estado);
    const media=document.createElement('span');media.dataset.valor='';media.textContent=valor===null?'':Number(valor).toLocaleString('es-ES',{maximumFractionDigits:2})+' ppb · Media';
    const barra=document.createElement('input');barra.dataset.indicador='';barra.type='range';barra.min='0';barra.max='120';barra.value=valor===null?'0':Math.min(120,Math.max(0,Number(valor)));barra.disabled=true;barra.setAttribute('aria-label','Nivel orientativo de ozono');barra.hidden=valor===null;
    const p=parrafo(periodo,'periodo-mapa');const nota=document.createElement('small');nota.textContent='Indicador orientativo de O₃; no equivale al ICA oficial.';
    c.append(titulo,media,barra,p,nota);destino.replaceChildren(c);
}

/** --------------------
 * Diseño lógico: destino,serie,unidad='ppb',barras=false,escala=null --> dibujarGraficoPanel() --> gráfico SVG accesible con los datos reales.
 * Entrada: destino,serie,unidad='ppb',barras=false,escala=null.
 * Salida: gráfico SVG accesible con los datos reales.
 * Descripción: Devuelve n calculado a partir del estado y parámetros actuales.
 * -------------------- */
function dibujarGraficoPanel(destino,serie,unidad='ppb',barras=false,escala=null) {
    destino.replaceChildren();const datos=serie.filter(p=>p.media!==null&&Number.isFinite(Number(p.media)));
    if(!datos.length){destino.append(parrafo('Sin mediciones en este periodo.','subtitulo'));return;}
    const crear=/** Entrada: etiqueta, atributos, contenido. Salida: Nodo SVG. Descripción: Crea el nodo SVG y aplica sus atributos y texto. */ (tag,attrs,texto)=>{const n=document.createElementNS('http://www.w3.org/2000/svg',tag);for(const[k,v]of Object.entries(attrs))n.setAttribute(k,v);if(texto!==undefined)n.textContent=texto;return n;};
    const min=escala?.min??Math.min(0,...datos.map(p=>Number(p.media))),max=escala?.max??Math.max(1,...datos.map(p=>Number(p.media)));
    const dias=serie.map(p=>Date.parse(p.dia)),desde=Math.min(...dias),hasta=Math.max(...dias);
    const x=/** Entrada: día. Salida: R. Descripción: Proyecta el instante del día sobre el eje horizontal del gráfico. */ dia=>desde===hasta?285:80+420*(Date.parse(dia)-desde)/(hasta-desde),y=/** Entrada: valor. Salida: R. Descripción: Proyecta el valor ambiental sobre el eje vertical del gráfico. */ v=>190-155*(Number(v)-min)/(max-min||1);
    const svg=crear('svg',{viewBox:'0 0 550 230',role:'img','aria-label':'Evolución diaria · '+unidad});
    for(let i=0;i<4;i++){const valor=min+(max-min)*i/3,alto=y(valor);svg.append(crear('line',{x1:65,x2:515,y1:alto,y2:alto,class:'rejilla'}),crear('text',{x:57,y:alto+4,'text-anchor':'end'},valor.toLocaleString('es-ES',{maximumFractionDigits:1})));}
    if(barras){for(const p of datos){const b=crear('rect',{x:x(p.dia)-14,y:Math.min(y(p.media),y(0)),width:28,height:Math.max(1,Math.abs(y(0)-y(p.media))),class:'serie-barra'});b.append(crear('title',{},p.dia+' · '+Number(p.media).toLocaleString('es-ES')+' '+unidad));svg.append(b);}}
    else{svg.append(crear('polyline',{points:datos.map(p=>x(p.dia)+','+y(p.media)).join(' '),class:'serie-linea'}));for(const p of datos){const c=crear('circle',{cx:x(p.dia),cy:y(p.media),r:4,fill:'#347653'});c.append(crear('title',{},p.dia+' · '+Number(p.media).toLocaleString('es-ES')+' '+unidad));svg.append(c);}}
    const etiquetas=barras?serie:[serie[0],...(serie.length>1?[serie.at(-1)]:[])];for(const p of etiquetas)svg.append(crear('text',{x:x(p.dia),y:216,'text-anchor':'middle'},p.dia.includes('T')?new Date(p.dia).toLocaleTimeString('es-ES',{hour:'2-digit',minute:'2-digit'}):p.dia.slice(5).split('-').reverse().join('/')));
    destino.append(svg);
}

class EstadisticasPanel {
    /** --------------------
     * Diseño lógico: destino,parques,comparar=false --> constructor() --> Ninguna (sin valor de retorno).
     * Entrada: destino,parques,comparar=false.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Inicializa destino, parques, comparando, resultados, consulta, form con las dependencias y valores recibidos.
     * -------------------- */
    constructor(destino,parques,comparar=false) {
        this.destino=destino;this.parques=parques;this.comparando=false;this.resultados=[];this.consulta=0;
        destino.innerHTML=`<div class="estadisticas-toolbar"><div class="modo-estadistica"><button data-modo="uno" aria-pressed="true">Ver estadísticas</button>${comparar?'<button data-modo="dos" class="secundario" aria-pressed="false">Comparar</button>':''}</div></div><section class="tarjeta"><form class="toolbar" data-filtros><label>Parque<select name="primero" required></select></label><label data-segundo hidden>Segundo parque<select name="segundo"></select></label><label>Desde<input name="desde" type="date" required></label><label>Hasta<input name="hasta" type="date" required></label><label>Medición<select name="tipo"><option value="O3">Ozono (O₃)</option><option value="TEMPERATURA">Temperatura</option></select></label><button type="submit">Filtrar</button></form></section><div data-calidad></div><div class="toolbar"><button data-pdf class="exportar-pdf">Descargar PDF</button><button data-excel class="exportar-excel">Descargar Excel</button></div><p data-aviso role="status"></p><div data-resultados></div>`;

        this.form=destino.querySelector('form');
        if(!comparar){destino.querySelector('.estadisticas-toolbar').hidden=true;this.form.elements.primero.closest('label').hidden=true;}
        for(const p of parques){this.form.elements.primero.append(new Option(p.nombre,p.id_parque));this.form.elements.segundo.append(new Option(p.nombre,p.id_parque));}
        if(parques.length>1)this.form.elements.segundo.selectedIndex=1;
        this.form.elements.desde.value=fechaInicioMapa();this.form.elements.hasta.value=fechaLocalMapa();
        this.form.addEventListener('submit',e=>{e.preventDefault();this.cargar();});
        for(const b of destino.querySelectorAll('[data-modo]'))b.addEventListener('click',()=>{this.comparando=b.dataset.modo==='dos';for(const otro of destino.querySelectorAll('[data-modo]'))otro.setAttribute('aria-pressed',String(otro===b));destino.querySelector('[data-segundo]').hidden=!this.comparando;this.form.elements.segundo.required=this.comparando;this.cargar();});
        destino.querySelector('[data-pdf]').addEventListener('click',()=>{if(this.resultados.length)window.print();else mensaje('Aplica un filtro con datos antes de descargar.',true);});
        destino.querySelector('[data-excel]').addEventListener('click',()=>this.excel());
        this.cargar();
    }

    /** --------------------
     * Diseño lógico: ninguna --> cargar() --> Promesa sin valor de retorno.
     * Entrada: ninguna.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Promesa; consulta solo los parques seleccionados y descarta respuestas obsoletas.
     * -------------------- */
    async cargar() {
        const f=Object.fromEntries(new FormData(this.form)),aviso=this.destino.querySelector('[data-aviso]');
        if(!f.primero){aviso.textContent='Crea un parque para consultar sus estadísticas.';return;}
        if(!f.desde||!f.hasta||f.desde>f.hasta){mensaje('Selecciona un intervalo de fechas válido.',true);return;}
        if(this.comparando&&(!f.segundo||f.primero===f.segundo)){mensaje('Selecciona dos parques diferentes.',true);return;}
        const ticket=++this.consulta,seleccion=this.comparando?[f.primero,f.segundo]:[f.primero];aviso.textContent='Consultando mediciones…';
        try{
            const datos=await Promise.all(seleccion.map(id=>conSesion(()=>logica.historialDelParque(Sesion.token(),{parques:id,desde:f.desde,hasta:f.hasta,tipo:f.tipo}))));
            if(ticket!==this.consulta)return;for(const r of this.resultados)r.instancia?.destruir();this.resultados=datos.map((d,i)=>({datos:d,parque:this.parques.find(p=>String(p.id_parque)===seleccion[i])}));
            const raiz=this.destino.querySelector('[data-resultados]');raiz.replaceChildren();
            const valores=datos.flatMap(d=>d.serie.map(p=>Number(p.media))),escala={min:Math.min(0,...valores),max:Math.max(1,...valores)};
            const calidad=this.destino.querySelector('[data-calidad]');calidad.hidden=f.tipo!=='O3';
            const medias=datos.map(d=>d.resumen.media).filter(v=>v!==null).map(Number);
            if(!calidad.hidden)dibujarCalidadPanel(calidad,medias.length?medias.reduce((a,b)=>a+b,0)/medias.length:null,`${f.desde} — ${f.hasta}${this.comparando?' · Media de ambos parques':''}`);
            const graficos=document.createElement('div'),mapas=document.createElement('div');graficos.className=mapas.className='panel-dos';
            for(const r of this.resultados){
                const articulo=document.createElement('article');articulo.className='tarjeta estadistica-lado';const h=document.createElement('h2');h.textContent=r.parque.nombre;
                const resumen=r.datos.resumen,unidad=f.tipo==='O3'?'ppb':'°C';articulo.append(h,parrafo(resumen.total?`Media: ${Number(resumen.media).toLocaleString('es-ES',{maximumFractionDigits:2})} ${unidad} · Mínimo: ${Number(resumen.minimo).toLocaleString('es-ES')} · Máximo: ${Number(resumen.maximo).toLocaleString('es-ES')}`:'Sin mediciones para estos filtros.','estadistica-valor'));
                const grafico=document.createElement('div');grafico.className='panel-grafico';articulo.append(grafico);dibujarGraficoPanel(grafico,r.datos.serie,unidad,false,escala);
                const mapaArticulo=document.createElement('article');mapaArticulo.className='tarjeta estadistica-lado';const nombre=document.createElement('h2');nombre.textContent='Mapa · '+r.parque.nombre;
                const mapa=document.createElement('div');mapa.className='estadistica-mapa';mapaArticulo.append(nombre,mapa,parrafo(`Concentración ${f.tipo==='O3'?'de O₃ · ppb':'de temperatura · °C'}. Manchas orientativas entre las posiciones registradas.`,'subtitulo'));
                if(this.comparando){graficos.append(articulo);mapas.append(mapaArticulo);}else{raiz.className='panel-dos';raiz.append(articulo,mapaArticulo);}
                r.mapa=mapa;
            }
            if(this.comparando){raiz.className='';raiz.append(graficos,mapas);}
            for(const r of this.resultados){r.instancia=new MapaMediciones(r.mapa);r.instancia.dibujar(r.datos.puntos,f.tipo,true);if(!r.datos.puntos.length)r.mapa.after(parrafo('No hay mediciones geolocalizadas en este periodo.'));}
            aviso.textContent=`Periodo: ${f.desde} — ${f.hasta}. ${datos.some(d=>d.simuladas)?'Incluye mediciones simuladas.':''}`;
        }catch(e){if(ticket===this.consulta){this.resultados=[];mensaje(e.message,true);aviso.textContent='No se pudieron cargar las estadísticas. Vuelve a filtrar.';}}
    }

    /** --------------------
     * Diseño lógico: ninguna --> excel() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Archivo Excel con hasta 25 lecturas recientes por cada parque seleccionado.
     * -------------------- */
    excel() {
        if(!this.resultados.length){mensaje('Aplica primero los filtros.',true);return;}
        const filas=[['Parque','Fecha UTC','Tipo','Valor','Unidad','Llavero','Latitud','Longitud','Simulada']];
        for(const r of this.resultados)for(const m of r.datos.mediciones)filas.push([r.parque.nombre,m.fecha_hora,m.tipo,m.valor,m.unidad,m.llavero,m.latitud,m.longitud,m.simulada?'Sí':'No']);
        descargarExcelPanel(filas,'mediciones-parques.xlsx');mensaje('Excel descargado con las últimas lecturas del filtro (hasta 25 por parque).');
    }
}

/** --------------------
 * Diseño lógico: mapa,contenedor --> controlAmpliarPanel() --> control de ampliar y minimizar, conservando el encuadre.
 * Entrada: mapa,contenedor.
 * Salida: control de ampliar y minimizar, conservando el encuadre.
 * Descripción: Devuelve b calculado a partir del estado y parámetros actuales.
 * -------------------- */
function controlAmpliarPanel(mapa,contenedor) {
    const control=L.control({position:'topleft'});control.onAdd=()=>{const b=L.DomUtil.create('button','boton-mapa');b.type='button';b.textContent='⛶';b.setAttribute('aria-label','Maximizar mapa');L.DomEvent.disableClickPropagation(b);L.DomEvent.on(b,'click',()=>{const ampliado=contenedor.classList.toggle('mapa-expandido');b.setAttribute('aria-label',ampliado?'Minimizar mapa':'Maximizar mapa');b.setAttribute('aria-pressed',String(ampliado));requestAnimationFrame(()=>mapa.invalidateSize());});return b;};control.addTo(mapa);
}
