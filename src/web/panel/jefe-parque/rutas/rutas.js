/*
 * Nombre: rutas.js
 * Descripción: Lista recorridos sincronizados del móvil y presenta sus posiciones y mediciones reales.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Avisos accesibles, formularios sin envíos dobles, contraseñas seguras y rutas con la base de Plesk.
 */
'use strict';

const RutasPanel = {
    pagina:1,mapa:null,
    /** --------------------
     * Diseño lógico: ninguna --> iniciar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Componente de listado y detalle; no reconstruye rutas inventadas desde mediciones.
     * -------------------- */
    iniciar() {
        elemento('panel-rutas').innerHTML='<section id="lista-rutas" class="tarjeta"><h2>Recorridos del parque</h2><div class="tabla-parque"><table><thead><tr><th>Guardabosques</th><th>Fecha y hora</th><th>Llavero</th><th>Distancia</th><th>Acción</th></tr></thead><tbody id="filas-rutas"></tbody></table></div><p id="aviso-rutas" role="status"></p><div class="toolbar"><button id="rutas-anterior" class="secundario">Anterior</button><span id="pagina-rutas"></span><button id="rutas-siguiente" class="secundario">Siguiente</button></div></section><section id="detalle-ruta" class="tarjeta" hidden><button id="volver-rutas" class="secundario" type="button">← Volver a rutas</button><h2 id="nombre-ruta"></h2><div id="datos-ruta" class="ruta-resumen"></div><label>Medición<select id="tipo-ruta"><option value="O3">Ozono (O₃)</option><option value="TEMPERATURA">Temperatura</option></select></label><div class="panel-dos"><div id="grafico-ruta" class="panel-grafico"></div><div id="mapa-ruta" class="estadistica-mapa"></div></div></section>';
        elemento('rutas-anterior').addEventListener('click',()=>RutasPanel.cargar(RutasPanel.pagina-1));elemento('rutas-siguiente').addEventListener('click',()=>RutasPanel.cargar(RutasPanel.pagina+1));
        elemento('volver-rutas').addEventListener('click',()=>{elemento('detalle-ruta').hidden=true;elemento('lista-rutas').hidden=false;document.querySelector('main').scrollTop=0;});
        elemento('tipo-ruta').addEventListener('change',RutasPanel.grafico);RutasPanel.cargar();
    },
    /** --------------------
     * Diseño lógico: pagina=1 --> cargar() --> Promesa sin valor de retorno.
     * Entrada: pagina=1.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Promesa con recorridos del parque autorizado.
     * -------------------- */
    async cargar(pagina=1) {
        const aviso=elemento('aviso-rutas');aviso.textContent='Consultando recorridos…';
        try{
            const d=await conSesion(()=>logica.recorridosDelParque(Sesion.token(),{pagina}));RutasPanel.pagina=d.pagina;
            const filas=elemento('filas-rutas');filas.replaceChildren(...d.rutas.map(r=>filaPanel([r.trabajador,new Date(r.inicio).toLocaleString('es-ES'),(r.clave_cliente?.startsWith('ejemplo-')?'Ejemplo · ':'')+(r.sensor||'Sin llavero'),Number(r.kilometros).toLocaleString('es-ES',{maximumFractionDigits:2})+' km',botonPanel('Ver ruta',()=>RutasPanel.ver(r.id_ruta))])));
            aviso.textContent=d.total?d.total+' recorridos sincronizados.':'No hay recorridos sincronizados. Finaliza uno en la app actualizada y sincronízalo desde el móvil.';
            elemento('pagina-rutas').textContent=d.pagina+' / '+Math.max(1,Math.ceil(d.total/20));elemento('rutas-anterior').disabled=d.pagina<=1;elemento('rutas-siguiente').disabled=d.pagina*20>=d.total;
        }catch(e){mensaje(e.message,true);aviso.textContent='No se pudieron cargar las rutas. Puedes actualizar la página para reintentar.';}
    },
    /** --------------------
     * Diseño lógico: id --> ver() --> Promesa sin valor de retorno.
     * Entrada: id.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Detalle con trazado GPS por segmentos y lecturas confirmadas.
     * -------------------- */
    async ver(id) {
        try{
            const d=await conSesion(()=>logica.verRecorrido(Sesion.token(),id));RutasPanel.datos=d;const r=d.ruta;elemento('lista-rutas').hidden=true;elemento('detalle-ruta').hidden=false;
            elemento('nombre-ruta').textContent='Ruta de '+r.trabajador;
            elemento('datos-ruta').replaceChildren(parrafo(new Date(r.inicio).toLocaleString('es-ES')),parrafo('Duración: '+Math.round((Date.parse(r.fin)-Date.parse(r.inicio))/60000)+' min'),parrafo(Number(r.kilometros).toLocaleString('es-ES',{maximumFractionDigits:2})+' km'),parrafo(d.mediciones.length+' mediciones'),...(r.clave_cliente?.startsWith('ejemplo-')?[parrafo('Ejemplo reconstruido del móvil de Julia; contiene mediciones simuladas.')]:[]));
            for(const p of elemento('datos-ruta').children){p.classList.add('ruta-dato');}
            RutasPanel.grafico();RutasPanel.mapa?.remove();RutasPanel.mapa=null;
            const contenedor=elemento('mapa-ruta');contenedor.hidden=!r.puntos.length;
            if(r.puntos.length){const mapa=L.map(contenedor);RutasPanel.mapa=mapa;L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap contributors'}).addTo(mapa);controlAmpliarPanel(mapa,contenedor);
                const segmentos=new Map();for(const p of r.puntos){if(!segmentos.has(p.segmento))segmentos.set(p.segmento,[]);segmentos.get(p.segmento).push([p.latitud,p.longitud]);}
                const grupo=L.featureGroup();for(const puntos of segmentos.values())L.polyline(puntos,{color:'#2d7753',weight:5}).addTo(grupo);grupo.addTo(mapa);mapa.fitBounds(L.latLngBounds(r.puntos.map(p=>[p.latitud,p.longitud])),{padding:[24,24],maxZoom:17});
                L.circleMarker([r.puntos[0].latitud,r.puntos[0].longitud],{color:'#1e7548',radius:7}).bindPopup('Inicio').addTo(mapa);L.circleMarker([r.puntos.at(-1).latitud,r.puntos.at(-1).longitud],{color:'#bd3940',radius:7}).bindPopup('Fin').addTo(mapa);
            }
            elemento('detalle-ruta').scrollIntoView({behavior:'smooth',block:'start'});
        }catch(e){mensaje(e.message,true);}
    },
    /** --------------------
     * Diseño lógico: ninguna --> grafico() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Gráfico de los valores del tipo elegido, sin sustituir temperaturas por ozono.
     * -------------------- */
    grafico() {
        const tipo=elemento('tipo-ruta').value;
        const serie=RutasPanel.datos.mediciones.filter(m=>m.tipo===tipo).map(m=>({dia:(m.fecha_hora.includes('T')?m.fecha_hora:m.fecha_hora.replace(' ','T')+'Z'),media:Number(m.valor)}));
        dibujarGraficoPanel(elemento('grafico-ruta'),serie,tipo==='O3'?'ppb':'°C');
    }
};
