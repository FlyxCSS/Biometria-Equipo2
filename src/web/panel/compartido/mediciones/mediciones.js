/*
 * Nombre: mediciones.js
 * Descripción: Piezas de mediciones reutilizables por los paneles: filas de tabla y mapa de concentraciones con manchas suaves.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 07/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen De Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Manchas de concentración suavizadas, marcadores identificables y presentación compacta de calidad y periodo.
 */
'use strict';



/** --------------------
 * Diseño lógico: valores --> filaTabla() --> Dato.
 * Entrada: valores.
 * Salida: Dato.
 * Descripción: Fila de tabla con texto seguro o nodos (botones) por celda.
 * -------------------- */
function filaTabla(valores) {
    const fila = document.createElement('tr');
    for (const valor of valores) {
        const celda = document.createElement('td');
        celda.append(valor);
        fila.append(celda);
    }
    return fila;
}



/** Entrada: ppb finitos. Salida: color CSS. Interpola la escala orientativa SENDA, no un ICA oficial. */
const ESCALA_OZONO = [[0,[76,175,96]],[45,[107,180,110]],[60,[226,181,74]],[75,[230,120,45]],[120,[210,50,45]]];
/** --------------------
 * Diseño lógico: ppb --> colorOzono() --> Valor devuelto: `rgb(${ca.map((v,k)=>Math.round(v+(cb[k]-v)*Math.max(0,(ppb-a)/(b-a)))).join(',')})`.
 * Entrada: ppb.
 * Salida: Valor devuelto: `rgb(${ca.map((v,k)=>Math.round(v+(cb[k]-v)*Math.max(0,(ppb-a)/(b-a)))).join(',')})`.
 * Descripción: Interpola el color RGB de la concentración sobre los cortes de la escala de ozono.
 * -------------------- */
function colorOzono(ppb) {
    for (let i=1;i<ESCALA_OZONO.length;i++) {
        const [b,cb]=ESCALA_OZONO[i], [a,ca]=ESCALA_OZONO[i-1];
        if (ppb<=b) return `rgb(${ca.map((v,k)=>Math.round(v+(cb[k]-v)*Math.max(0,(ppb-a)/(b-a)))).join(',')})`;
    }
    return 'rgb(210,50,45)';
}
/** --------------------
 * Diseño lógico: valor --> nivelOzono() --> nivel orientativo, sin clasificar ausencias como buena calidad.
 * Entrada: valor.
 * Salida: nivel orientativo, sin clasificar ausencias como buena calidad.
 * Descripción: Nivel orientativo, sin clasificar ausencias como buena calidad.
 * -------------------- */
function nivelOzono(valor) {
    return valor === null || !Number.isFinite(Number(valor)) ? 'sin datos' : Number(valor)<45 ? 'buena' : Number(valor)<75 ? 'moderada' : 'mala';
}
/* Distancia de interpolación fija en metros reales, igual en cualquier zoom: las lecturas a menos de
 * ZONA_PLENA pesan del todo y, entre ZONA_PLENA y ZONA_MAXIMA, cada vez menos. Más allá no se mezclan,
 * así que al alejar el mapa las zonas verdes y rojas siguen separadas en vez de promediarse. */
const ZONA_PLENA = 50, ZONA_MAXIMA = 100;
/** Radio mínimo en píxeles de pantalla para que una zona siga viéndose al alejar el mapa. */
const ZONA_MINIMA_PX = 10;

/** --------------------
 * Diseño lógico: metros --> pesoZona() --> R en [0, 1].
 * Entrada: distancia real en metros.
 * Salida: peso de la lectura: 1 hasta ZONA_PLENA, decrece hasta 0 en ZONA_MAXIMA.
 * Descripción: Núcleo de la interpolación por distancia fija.
 * -------------------- */
function pesoZona(metros) {
    return metros <= ZONA_PLENA ? 1 : metros >= ZONA_MAXIMA ? 0 : (ZONA_MAXIMA - metros) / (ZONA_MAXIMA - ZONA_PLENA);
}

/** --------------------
 * Diseño lógico: x,y,puntos,factor=1 --> estimarMancha() --> {valor, opacidad} o null.
 * Entrada: x,y en metros proyectados (EPSG:3857); puntos {x,y,valor}; factor = cos(latitud) para pasar a metros reales.
 * Salida: media ponderada de las lecturas a menos de ZONA_MAXIMA metros y su cobertura, o null si no hay ninguna.
 * Descripción: Normaliza por los pesos para que acumular lecturas bajas no simule un foco alto.
 * -------------------- */
function estimarMancha(x,y,puntos,factor=1) {
    let suma=0,pesos=0,cercania=0;
    const alcance=ZONA_MAXIMA/factor;
    for(const p of puntos) {
        const dx=p.x-x, dy=p.y-y;
        if(Math.abs(dx)>=alcance || Math.abs(dy)>=alcance) continue;
        const w=pesoZona(Math.hypot(dx,dy)*factor);
        if(w<=0) continue;
        suma+=p.valor*w; pesos+=w; cercania=Math.max(cercania,w);
    }
    return pesos>0 ? {valor:suma/pesos,opacidad:Math.min(.95,.35+cercania*.6)} : null;
}

/** --------------------
 * Diseño lógico: puntos --> valoresDeZona() --> puntos con .local.
 * Entrada: puntos {x,y,valor,lat} en metros proyectados.
 * Salida: los mismos puntos con .local = interpolación a 50–100 m alrededor de cada uno (independiente del zoom).
 * Descripción: Rejilla de 100 m para que el coste sea lineal y no cuadrático.
 * -------------------- */
function valoresDeZona(puntos) {
    const rejilla=new Map(), celda=p=>Math.floor(p.x/200)+':'+Math.floor(p.y/200);
    for(const p of puntos){const k=celda(p);if(!rejilla.has(k))rejilla.set(k,[]);rejilla.get(k).push(p);}
    for(const p of puntos) {
        const factor=Math.max(.087,Math.cos((p.lat??0)*Math.PI/180)), cx=Math.floor(p.x/200), cy=Math.floor(p.y/200), cerca=[];
        const vecinas=Math.ceil(ZONA_MAXIMA/factor/200);
        for(let i=-vecinas;i<=vecinas;i++) for(let j=-vecinas;j<=vecinas;j++) cerca.push(...(rejilla.get((cx+i)+':'+(cy+j))||[]));
        p.local=estimarMancha(p.x,p.y,cerca,factor)?.valor ?? p.valor;
    }
    return puntos;
}

/** --------------------
 * Diseño lógico: ctx,ancho,alto,puntos,aLienzo,lienzoPorMetro,color --> dibujarZonas() --> número de píxeles pintados.
 * Entrada: contexto 2D del lienzo, su tamaño, puntos con .local, función que pasa un punto a píxel del lienzo,
 *          píxeles de lienzo por metro real, píxeles de lienzo mínimos del radio y función de color.
 * Salida: píxeles pintados.
 * Descripción: Cada píxel toma el color de la zona más cercana dentro de su radio (100 m, o el mínimo visible).
 *              Nunca promedia zonas distintas, así que alejar el mapa no mezcla los colores.
 * -------------------- */
function dibujarZonas(ctx,ancho,alto,puntos,aLienzo,lienzoPorMetro,minimoLienzo,color) {
    const radio=Math.max(ZONA_MAXIMA*lienzoPorMetro,minimoLienzo), plena=radio*ZONA_PLENA/ZONA_MAXIMA;
    const mejor=new Float32Array(ancho*alto).fill(Infinity), valor=new Float32Array(ancho*alto);
    for(const p of puntos) {
        const [px,py]=aLienzo(p);
        if(px<-radio||py<-radio||px>ancho+radio||py>alto+radio) continue;
        const x0=Math.max(0,Math.floor(px-radio)), x1=Math.min(ancho-1,Math.ceil(px+radio));
        const y0=Math.max(0,Math.floor(py-radio)), y1=Math.min(alto-1,Math.ceil(py+radio));
        for(let y=y0;y<=y1;y++) for(let x=x0;x<=x1;x++) {
            const d=Math.hypot(x+.5-px,y+.5-py), i=y*ancho+x;
            if(d<radio && d<mejor[i]) { mejor[i]=d; valor[i]=p.local; }
        }
    }
    let pintados=0;
    for(let i=0;i<mejor.length;i++) {
        const d=mejor[i];
        if(d===Infinity) continue;
        ctx.globalAlpha=d<=plena?.9:.9*(radio-d)/(radio-plena);
        ctx.fillStyle=color(valor[i]);
        ctx.fillRect(i%ancho,Math.floor(i/ancho),1,1);
        pintados++;
    }
    ctx.globalAlpha=1;
    return pintados;
}
/** Mapa reutilizable: un objeto por contenedor; puntos registrados y superficie estimada separadas. */
class MapaMediciones {
    #contenedor; #mapa=null; #capa=null; #superficie=null; #calor=null; #puntos=[]; #tipo='O3'; #lecturas=[]; #leyenda=null; #salirPantalla=null;
    /** --------------------
     * Diseño lógico: contenedor --> constructor() --> Ninguna (sin valor de retorno).
     * Entrada: contenedor.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Construye la instancia con las dependencias recibidas y prepara su estado inicial.
     * -------------------- */
    constructor(contenedor) { this.#contenedor=contenedor; }
    /** --------------------
     * Diseño lógico: ninguna --> destruir() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Ninguna; libera el mapa al cambiar filtros o pantalla.
     * -------------------- */
    destruir() { if(this.#salirPantalla)document.removeEventListener('keydown',this.#salirPantalla); this.#mapa?.remove(); this.#mapa=null; }
    /** --------------------
     * Diseño lógico: puntos,tipo='O3',calor=false --> dibujar() --> booleano de cobertura; representa datos y ajusta encuadre.
     * Entrada: puntos,tipo='O3',calor=false.
     * Salida: booleano de cobertura; representa datos y ajusta encuadre.
     * Descripción: Booleano de cobertura; representa datos y ajusta encuadre.
     * -------------------- */
    dibujar(puntos,tipo='O3',calor=false) {
        this.#capa?.clearLayers();
        this.#superficie?.clearLayers(); this.#calor=null;
        this.#puntos=[];
        const validos=puntos.filter(p=>p.latitud!==null && p.longitud!==null && Number.isFinite(Number(p.media)) && Number.isFinite(Number(p.latitud)) && Number.isFinite(Number(p.longitud)) && Math.abs(Number(p.latitud))<=85 && Math.abs(Number(p.longitud))<=180);
        this.#lecturas=validos;
        this.#contenedor.hidden=!validos.length || !window.L;
        if(this.#contenedor.hidden) return false;
        if(!this.#mapa) {
            this.#mapa=L.map(this.#contenedor);
            const calles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                maxZoom:19, attribution:'Tiles © Esri — Esri, HERE, Garmin, USGS, NGA, EPA, NPS', referrerPolicy:'strict-origin-when-cross-origin',
            });
            const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom:19, attribution:'© OpenStreetMap contributors', referrerPolicy:'strict-origin-when-cross-origin',
            }).addTo(this.#mapa);
            calles.on('tileerror',()=>{ this.#contenedor.setAttribute('aria-description','No se ha podido cargar parte del mapa base. Puede cambiar de capa.'); });
            this.#capa=L.featureGroup();
            const pantalla=L.control({position:'topleft'});pantalla.onAdd=()=>{const boton=L.DomUtil.create('button','boton-mapa');boton.type='button';boton.textContent='⛶';boton.title='Maximizar mapa';boton.setAttribute('aria-label','Maximizar mapa');L.DomEvent.disableClickPropagation(boton);L.DomEvent.on(boton,'click',()=>{const expandido=this.#contenedor.classList.toggle('mapa-expandido');boton.title=expandido?'Minimizar mapa':'Maximizar mapa';boton.setAttribute('aria-label',boton.title);boton.setAttribute('aria-pressed',String(expandido));requestAnimationFrame(()=>this.#mapa.invalidateSize());});return boton;};pantalla.addTo(this.#mapa);
            this.#salirPantalla=e=>{if(e.key==='Escape'&&this.#contenedor.classList.contains('mapa-expandido')){this.#contenedor.querySelector('.boton-mapa').click();}};
            document.addEventListener('keydown',this.#salirPantalla);
            if(!this.#contenedor.closest('.senda-ambiental')) {
                const leyenda=L.control({position:'bottomleft'});
                leyenda.onAdd=()=>{this.#leyenda=L.DomUtil.create('div','leyenda-estadistica');return this.#leyenda;};
                leyenda.addTo(this.#mapa);
            }
            this.#capa.on('add',()=>this.#dibujarMarcadores());
            this.#capa.on('remove',()=>this.#capa.clearLayers());
            this.#superficie=L.layerGroup().addTo(this.#mapa);
            L.control.scale({imperial:false}).addTo(this.#mapa);
            // LayerControl de las prácticas Folium: fondos y capas independientes, con atribución visible.
            L.control.layers({'OpenStreetMap':osm,'Esri · Calles':calles}, {'Puntos registrados':this.#capa,'Calor estimado':this.#superficie}, {collapsed:true}).addTo(this.#mapa);
            this.#mapa.on('moveend',()=>this.#interpolar());
            this.#mapa.on('overlayadd',evento=>{
                if(evento.layer===this.#superficie) this.#interpolar();
            });
        }
        const limites=L.latLngBounds([]);
        for(const p of validos) {
            const coordenadas=L.latLng(Number(p.latitud),Number(p.longitud));
            limites.extend(coordenadas);
            if(calor) {
                const m=L.CRS.EPSG3857.project(coordenadas);
                this.#puntos.push({x:m.x,y:m.y,lat:coordenadas.lat,lng:coordenadas.lng,valor:Number(p.media)});
            }
        }
        this.#tipo=tipo;
        if(this.#leyenda){this.#leyenda.classList.toggle('temperatura',tipo!=='O3');this.#leyenda.replaceChildren();const titulo=document.createElement('strong');titulo.textContent=tipo==='O3'?'Concentración de ozono · ppb':'Temperatura · °C';const escala=document.createElement('div');escala.className='escala-estadistica';const valores=document.createElement('span');valores.textContent=tipo==='O3'?'0 · 45 · 75 · 120+':'<0 · 15 · 30+';this.#leyenda.append(titulo,escala,valores);}
        this.#mapa.invalidateSize();
        this.#mapa.fitBounds(limites,{padding:[24,24],maxZoom:17});
        if(this.#mapa.hasLayer(this.#capa)) this.#dibujarMarcadores();
        this.#interpolar();
        return this.#calor !== null;
    }

    /** --------------------
     * Diseño lógico: ninguna --> #dibujarMarcadores() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Añade marcadores Leaflet con valor, unidad y fecha y construye su contenido sin interpretar HTML del usuario.
     * -------------------- */
    #dibujarMarcadores() {
        const tipo=this.#tipo;
        for(const p of this.#lecturas) {
            const valor=Number(p.media), coordenadas=[Number(p.latitud),Number(p.longitud)];
            const detalle=document.createElement('div');
            detalle.textContent=`Media: ${valor.toLocaleString('es-ES')} ${tipo==='O3'?'ppb':'°C'} · ${p.total} lecturas`;
            if(p.ultima) detalle.append(document.createElement('br'),`Última captura: ${new Date(p.ultima).toLocaleString('es-ES',{timeZone:'Europe/Madrid'})}`);
            if(Number(p.simuladas)) detalle.append(document.createElement('br'),'Incluye datos simulados');
            L.marker(coordenadas, {title:'Medición registrada: '+valor+' '+(tipo==='O3'?'ppb':'°C'),
                icon:L.divIcon({className:'senda-punto nivel-'+(tipo==='O3'?nivelOzono(valor):'temperatura'),html:'<span aria-hidden="true">!</span>',iconSize:[24,24],iconAnchor:[12,12]}),
            }).bindPopup(detalle).addTo(this.#capa);
        }
    }
    /** --------------------
     * Diseño lógico: valor --> #color() --> color CSS según la magnitud seleccionada.
     * Entrada: valor.
     * Salida: color CSS según la magnitud seleccionada.
     * Descripción: Devuelve this.#tipo==='O3'?colorOzono(valor):valor<0?'#345bca':valor<15?'#71c2e0':valor<30?'#f8d774':'#c7392e' calculado a partir del estado y parámetros actuales.
     * -------------------- */
    #color(valor) { return this.#tipo==='O3'?colorOzono(valor):valor<0?'#345bca':valor<15?'#71c2e0':valor<30?'#f8d774':'#c7392e'; }
    /** --------------------
     * Diseño lógico: ninguna --> #interpolar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Capa de imagen; interpolación fija de 50-100 m (igual en cualquier zoom), sin bloquear los gestos.
     * -------------------- */
    #interpolar() {
        this.#superficie?.clearLayers(); this.#calor=null;
        if(!this.#puntos.length || !this.#mapa.hasLayer(this.#superficie)) return;
        if(!this.#puntos[0].hasOwnProperty('local')) valoresDeZona(this.#puntos);
        const size=this.#mapa.getSize(), bounds=this.#mapa.getBounds();
        // Lienzo a un tercio de la pantalla: suficiente para ver zonas de 50-100 m sin coste excesivo.
        const canvas=document.createElement('canvas');
        canvas.width=Math.max(1,Math.min(480,Math.ceil(size.x/3))); canvas.height=Math.max(1,Math.min(360,Math.ceil(size.y/3)));
        const escala=canvas.width/size.x, ctx=canvas.getContext('2d');
        const centro=this.#mapa.getCenter(), factor=Math.max(.087,Math.cos(centro.lat*Math.PI/180));
        const esquina=L.CRS.EPSG3857.project(bounds.getNorthEast()), opuesta=L.CRS.EPSG3857.project(bounds.getSouthWest());
        const pantallaPorMetro=size.x/Math.max(1e-9,(esquina.x-opuesta.x)*factor);
        const pintadas=dibujarZonas(ctx,canvas.width,canvas.height,this.#puntos,
            p=>{const q=this.#mapa.latLngToContainerPoint([p.lat,p.lng]);return [q.x*escala,q.y*escala];},
            pantallaPorMetro*escala,ZONA_MINIMA_PX*escala,v=>this.#color(v));
        if(!pintadas) return;
        this.#calor=L.imageOverlay(canvas.toDataURL(),bounds,{opacity:.78,interactive:false,className:'senda-calor'}).addTo(this.#superficie);
        this.#calor.bringToBack();
    }
}

/** --------------------
 * Diseño lógico: contenedor,datos,tipo,filtros={} --> actualizarResumenAmbiental() --> Ninguna (sin valor de retorno).
 * Entrada: contenedor,datos,tipo,filtros={}.
 * Salida: Ninguna (sin valor de retorno).
 * Descripción: Ninguna; representa nivel, resumen y gráfico accesible.
 * -------------------- */
function actualizarResumenAmbiental(contenedor,datos,tipo,filtros={}) {
    if(!contenedor) return;
    const calidad=(contenedor.querySelector('#calidad-ozono')||document.getElementById('calidad-ozono')), resumen=datos?.resumen;
    calidad.hidden=tipo!=='O3';
    const valor=resumen?.media ?? null, nivel=nivelOzono(valor);
    calidad.dataset.nivel=nivel;
    const etiqueta=valor===null?'Sin datos':nivel==='buena'?'Buena':nivel==='moderada'?'Media':'Mala';
    calidad.querySelector('[data-nivel]').textContent=etiqueta;
    calidad.querySelector('[data-valor]').textContent=valor===null?'':`${Number(valor).toLocaleString('es-ES',{maximumFractionDigits:2})} ppb · Media`;
    const meter=calidad.querySelector('[data-indicador]'); meter.hidden=valor===null; meter.value=Math.min(120,Math.max(0,Number(valor))); meter.setAttribute('aria-valuetext',`${valor} ppb, ${nivel}`);
    const fechaVisible = /** Entrada: fecha. Salida: Text. Descripción: Formatea fecha y hora para la tabla de mediciones. */ texto => texto ? new Date(texto+'T12:00:00Z').toLocaleDateString('es-ES',{timeZone:'Europe/Madrid'}) : '';
    calidad.querySelector('[data-periodo]').textContent=datos ?
        `${fechaVisible(filtros.desde) || 'Todo el histórico'}${filtros.hasta?' — '+fechaVisible(filtros.hasta):''}${datos.simuladas?' · Incluye datos simulados':''}` : '';
    const stats=contenedor.querySelector('#estadisticas-mapa'); stats.replaceChildren();
    if(!resumen?.total) return;
    const unidad=tipo==='O3'?'ppb':'°C';
    for(const [etiqueta,clave] of [['Mínimo','minimo'],['Media','media'],['Máximo','maximo']]) {
        const p=document.createElement('p'), strong=document.createElement('strong');
        strong.textContent=Number(resumen[clave]).toLocaleString('es-ES',{maximumFractionDigits:2})+' '+unidad; p.append(etiqueta,strong); stats.append(p);
    }
}

/** --------------------
 * Diseño lógico: ninguna --> fechaLocalMapa() --> YYYY-MM-DD de hoy en Europe/Madrid para filtros coherentes con el servidor.
 * Entrada: ninguna.
 * Salida: YYYY-MM-DD de hoy en Europe/Madrid para filtros coherentes con el servidor.
 * Descripción: Devuelve `${p.year}-${p.month}-${p.day}` calculado a partir del estado y parámetros actuales.
 * -------------------- */
function fechaLocalMapa() {
    const partes=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Madrid',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
    const p=Object.fromEntries(partes.map(p=>[p.type,p.value])); return `${p.year}-${p.month}-${p.day}`;
}

/** --------------------
 * Diseño lógico: ninguna --> fechaInicioMapa() --> fecha de hace tres meses naturales, ajustada al último día válido del mes.
 * Entrada: ninguna.
 * Salida: fecha de hace tres meses naturales, ajustada al último día válido del mes.
 * Descripción: Devuelve fecha.toISOString().slice(0, 10) calculado a partir del estado y parámetros actuales.
 * -------------------- */
function fechaInicioMapa() {
    const fecha = new Date(fechaLocalMapa() + 'T00:00:00Z');
    const dia = fecha.getUTCDate();
    fecha.setUTCDate(1);
    fecha.setUTCMonth(fecha.getUTCMonth() - 3);
    const ultimo = new Date(Date.UTC(fecha.getUTCFullYear(), fecha.getUTCMonth() + 1, 0)).getUTCDate();
    fecha.setUTCDate(Math.min(dia, ultimo));
    return fecha.toISOString().slice(0, 10);
}
