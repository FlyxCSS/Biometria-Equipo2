/*
 * Nombre: inicio.js
 * Descripción: Compone las pantallas de la organización y conserva el aislamiento entre parques.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 09/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Paneles de parques, responsables, guardabosques y estadísticas con acceso por organización.
 */
'use strict';

const PanelOrganizacion = {
    resumen:null, personas:[],vista:document.body.dataset.vista,
    /** --------------------
     * Diseño lógico: ninguna --> cargar() --> Promesa sin valor de retorno.
     * Entrada: ninguna.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Promesa con recursos propios y actualización de la vista.
     * -------------------- */
    async cargar() {
        PanelOrganizacion.resumen=await conSesion(()=>logica.parquesOrganizacion(Sesion.token()));
        elemento('organizacion-nombre').textContent=PanelOrganizacion.resumen.organizacion;
        if(['jefes-parque','guardabosques'].includes(PanelOrganizacion.vista)){
            const d=await conSesion(()=>PanelOrganizacion.vista==='jefes-parque'?logica.jefesParqueOrganizacion(Sesion.token()):logica.guardabosquesOrganizacion(Sesion.token()));
            PanelOrganizacion.personas=d.jefes||d.trabajadores;
        }
        PanelOrganizacion.mostrar();
    },
    /** --------------------
     * Diseño lógico: ninguna --> mostrar() --> tabla filtrada por nombre y, en guardabosques, parque.
     * Entrada: ninguna.
     * Salida: tabla filtrada por nombre y, en guardabosques, parque.
     * Descripción: Devuelve estado calculado a partir del estado y parámetros actuales.
     * -------------------- */
    mostrar() {
        const filas=elemento('filas-organizacion');if(!filas)return;filas.replaceChildren();
        const parques=PanelOrganizacion.vista==='parques',q=elemento('buscar-organizacion').value;
        const datos=parques?PanelOrganizacion.resumen.parques:PanelOrganizacion.personas;
        for(const d of datos.filter(d=>coincidePanel(q,d.nombre)&&(!elemento('filtrar-parque')?.value||String(d.id_parque)===elemento('filtrar-parque').value))){
            const valores=parques?[d.nombre,d.ubicacion,d.cupo_llaveros,d.vinculados]:[d.nombre,d.email,d.parque,(()=>{const estado=document.createElement('span');estado.className='parque-badge'+(Number(d.activo)?'':' inactivo');estado.textContent=Number(d.activo)?'Activo':'Inactivo';return estado;})()];
            if(PanelOrganizacion.vista!=='guardabosques'){
                const acciones=document.createElement('div');acciones.className='acciones';
                if(!parques)acciones.append(botonPanel(Number(d.activo)?'Desactivar':'Reactivar',async()=>{const r=await conSesion(()=>logica.actualizarJefeParqueOrganizacion(Sesion.token(),{id_usuario:Number(d.id_usuario),nombre:d.nombre,correo:d.email,id_parque:Number(d.id_parque),activo:!Number(d.activo)}));await PanelOrganizacion.cargar();mensaje(r.mensaje);},'boton-estado'));
                acciones.append(botonPanel('Editar',()=>parques?PanelOrganizacion.editarParque(d):PanelOrganizacion.editarJefe(d)),botonPanel('Eliminar',()=>confirmarPanel('¿Eliminar '+(parques?'parque':'jefe de parque')+'?',`¿Quieres eliminar ${d.nombre}? ${parques?'Si tiene recursos o histórico asociado, el servidor impedirá eliminarlo.':'Se eliminará definitivamente su cuenta y sus datos asociados. Esta acción no se puede deshacer.'}`,async()=>{
                    const r=await conSesion(()=>parques?logica.eliminarParqueOrganizacion(Sesion.token(),{id_parque:Number(d.id_parque)}):logica.eliminarJefeParqueOrganizacion(Sesion.token(),{id_usuario:Number(d.id_usuario)}));await PanelOrganizacion.cargar();mensaje(r.mensaje);
                }),'peligro'));valores.push(acciones);
            }
            filas.append(filaPanel(valores));
        }
        elemento('aviso-organizacion').textContent=filas.childElementCount?`${filas.childElementCount} registros`:'No hay registros con estos filtros.';
    },
    /** --------------------
     * Diseño lógico: p=null --> editarParque() --> Ninguna (sin valor de retorno).
     * Entrada: p=null.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Formulario de nombre, ubicación y cupo entero libre.
     * -------------------- */
    editarParque(p=null) {
        formularioPanel(p?'Editar parque':'Crear parque',[{nombre:'nombre',etiqueta:'Nombre'},{nombre:'ubicacion',etiqueta:'Ubicación'},{nombre:'cupo_llaveros',etiqueta:'Número máximo de llaveros',tipo:'number'}],async datos=>{
            datos.cupo_llaveros=Number(datos.cupo_llaveros);if(p)datos.id_parque=Number(p.id_parque);
            const r=await conSesion(()=>p?logica.actualizarParqueOrganizacion(Sesion.token(),datos):logica.crearParqueOrganizacion(Sesion.token(),datos));await PanelOrganizacion.cargar();mensaje(r.mensaje);
        },p||{cupo_llaveros:0},`Disponibles para distribuir: ${PanelOrganizacion.resumen.disponibles}. El cupo no puede ser inferior a los llaveros ya asignados.`);
    },
    /** --------------------
     * Diseño lógico: j=null --> editarJefe() --> Ninguna (sin valor de retorno).
     * Entrada: j=null.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Formulario de alta por correo o edición y reasignación autorizada.
     * -------------------- */
    editarJefe(j=null) {
        const campos=[{nombre:'nombre',etiqueta:'Nombre'},{nombre:'correo',etiqueta:'Correo electrónico',tipo:'email'},{nombre:'id_parque',etiqueta:'Parque',opciones:PanelOrganizacion.resumen.parques.map(p=>({valor:p.id_parque,texto:p.nombre}))}];
        if(j)campos.push({nombre:'activo',etiqueta:'Estado de la cuenta',opciones:[{valor:'1',texto:'Activa'},{valor:'0',texto:'Inactiva'}]});
        if(!PanelOrganizacion.resumen.parques.length){mensaje('Crea un parque antes de registrar un jefe.',true);return;}
        formularioPanel(j?'Editar jefe de parque':'Crear jefe de parque',campos,async datos=>{
            datos.id_parque=Number(datos.id_parque);if(j){datos.id_usuario=Number(j.id_usuario);datos.activo=datos.activo==='1';}
            const r=await conSesion(()=>j?logica.actualizarJefeParqueOrganizacion(Sesion.token(),datos):logica.crearJefeParqueOrganizacion(Sesion.token(),datos));await PanelOrganizacion.cargar();mensaje(r.mensaje);
        },j?{...j,correo:j.email,activo:Number(j.activo)?'1':'0'}:{id_parque:PanelOrganizacion.resumen.parques[0].id_parque},j?'Puedes cambiar su parque o activar y desactivar la cuenta.':'Recibirá un enlace para establecer su contraseña.');
    },
    /** --------------------
     * Diseño lógico: ninguna --> inicio() --> Promesa sin valor de retorno.
     * Entrada: ninguna.
     * Salida: Promesa sin valor de retorno.
     * Descripción: Resumen real, medias por parque y gráficos de evolución.
     * -------------------- */
    async inicio() {
        const r=PanelOrganizacion.resumen;
        const [guardas,ambiental,total]=await Promise.all([
            conSesion(()=>logica.guardabosquesOrganizacion(Sesion.token())),conSesion(()=>logica.resumenOrganizacion(Sesion.token())),
            conSesion(()=>logica.historialDelParque(Sesion.token(),{tipo:'O3',desde:fechaInicioMapa(),hasta:fechaLocalMapa()}))
        ]);
        elemento('total-parques').textContent=r.parques.length;elemento('contrato').textContent=r.distribuidos+' / '+r.contratados;elemento('total-guardabosques').textContent=guardas.trabajadores.length;
        dibujarGraficoPanel(elemento('grafico-organizacion'),total.serie,'ppb');
        const orden=ambiental.parques.filter(p=>p.media!==null).sort((a,b)=>Number(a.media)-Number(b.media));
        const media=orden.length?orden.reduce((n,p)=>n+Number(p.media),0)/orden.length:null;
        dibujarCalidadPanel(elemento('calidad-organizacion'),media,'Media de los parques · últimos tres meses');
        for(const [id,p] of [['mejor-parque',orden[0]],['peor-parque',orden.at(-1)]]) {
            const n=elemento(id);n.replaceChildren();if(!p){n.textContent='Sin datos';continue;}
            const titulo=document.createElement('strong');titulo.textContent=p.nombre;
            const valor=document.createElement('span');valor.textContent=Number(p.media).toLocaleString('es-ES',{maximumFractionDigits:2})+' ppb · Media';
            const estado=document.createElement('strong'),nivel=nivelOzono(Number(p.media));estado.textContent=nivel==='buena'?'Buena':nivel==='moderada'?'Media':'Mala';estado.className='calidad-chip calidad-'+nivel;
            n.append(titulo,valor,estado);
        }
        const dias=[];for(let i=6;i>=0;i--){const d=new Date();d.setUTCDate(d.getUTCDate()-i);const dia=d.toISOString().slice(0,10);dias.push({dia,media:ambiental.semana.find(p=>p.dia===dia)?.media??null});}
        dibujarGraficoPanel(elemento('grafico-semana'),dias,'ppb',true);
    }
};
(async()=>{
    const u=await exigirPanel(['organizacion']);if(!u)return;elemento('nombre-cuenta').textContent=u.nombre;elemento('salir').addEventListener('click',cerrarSesion);elemento('cargando-organizacion').hidden=true;elemento('panel-organizacion').hidden=false;
    if(PanelOrganizacion.vista==='inicio')elemento('saludo').textContent='Hola, '+u.nombre;
    try{
        if(PanelOrganizacion.vista==='soporte'){await Soporte.montar(elemento('soporte'),false);return;}
        if(PanelOrganizacion.vista==='suscripcion'){await Suscripciones.organizacion(elemento('suscripcion'));return;}
        await PanelOrganizacion.cargar();
        if(PanelOrganizacion.vista==='inicio')await PanelOrganizacion.inicio();
        if(PanelOrganizacion.vista==='mediciones')new EstadisticasPanel(elemento('seccion-estadisticas'),PanelOrganizacion.resumen.parques,true);
        elemento('buscar-organizacion')?.addEventListener('input',PanelOrganizacion.mostrar);elemento('buscar-registros')?.addEventListener('click',PanelOrganizacion.mostrar);
        elemento('crear-registro')?.addEventListener('click',()=>PanelOrganizacion.vista==='parques'?PanelOrganizacion.editarParque():PanelOrganizacion.editarJefe());
        const filtro=elemento('filtrar-parque');if(filtro){for(const p of PanelOrganizacion.resumen.parques)filtro.append(new Option(p.nombre,p.id_parque));filtro.addEventListener('change',PanelOrganizacion.mostrar);}
    }catch(e){mensaje(e.message,true);}
})();
