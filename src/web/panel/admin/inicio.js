/*
 * Nombre: inicio.js
 * Descripción: Carga el resumen administrativo y gestiona organizaciones y consultas autorizadas.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 04/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Avisos accesibles, formularios sin envíos dobles, contraseñas seguras y rutas con la base de Plesk.
 */
'use strict';

const PanelAdmin = {
    organizaciones: [],
    /** Entrada: ninguna. Salida: promesa; actualiza listado y contadores con datos del servidor. */
    async cargar() {
        const d=await conSesion(()=>logica.organizacionesAdmin(Sesion.token()));PanelAdmin.organizaciones=d.organizaciones;
        if(elemento('total-organizaciones'))elemento('total-organizaciones').textContent=d.resumen.organizaciones;
        if(elemento('organizaciones-activas'))elemento('organizaciones-activas').textContent=d.resumen.activas+' / '+d.resumen.organizaciones;
        if(elemento('llaveros-contratados'))elemento('llaveros-contratados').textContent=d.resumen.contratados;
        PanelAdmin.mostrar();
    },
    /** Entrada: ninguna. Salida: filas del resumen o del listado filtradas por nombre. */
    mostrar() {
        const resumen=elemento('organizaciones-resumen'),lista=elemento('filas-admin');
        if(resumen){resumen.replaceChildren(...PanelAdmin.organizaciones.slice(0,7).map(o=>filaPanel([o.nombre,o.llaveros_contratados])));return;}
        if(!lista)return;lista.replaceChildren();
        for(const o of PanelAdmin.organizaciones.filter(o=>coincidePanel(elemento('buscar-admin').value,o.nombre))){
            const acciones=document.createElement('div');acciones.className='acciones';
            acciones.append(botonPanel('Editar',()=>PanelAdmin.editar(o)),botonPanel('Eliminar',()=>confirmarPanel('¿Eliminar organización?',`¿Quieres retirar ${o.nombre}? Sus cuentas perderán el acceso y se conservará su histórico.`,async()=>{
                const r=await conSesion(()=>logica.eliminarOrganizacion(Sesion.token(),{id_organizacion:o.id_organizacion}));await PanelAdmin.cargar();mensaje(r.mensaje);
            }),'peligro'));
            lista.append(filaPanel([o.nombre,o.email_contacto,o.llaveros_contratados,o.estado==='activo'?'Activa':'Inactiva',acciones]));
        }
        elemento('aviso-listado').textContent=lista.childElementCount?`${lista.childElementCount} organizaciones`:'No hay organizaciones que coincidan con la búsqueda.';
    },
    /** Entrada: organización opcional. Salida: diálogo para crear o editar nombre, correo y contrato. */
    editar(org=null) {
        formularioPanel(org?'Editar organización':'Crear organización',[
            {nombre:'nombre',etiqueta:'Nombre de la organización'}, {nombre:'email_contacto',etiqueta:'Correo del responsable',tipo:'email'},
            {nombre:'llaveros_contratados',etiqueta:'Pack de llaveros contratados',opciones:[10,25,50].map(n=>({valor:n,texto:'Pack de '+n+' llaveros'}))}
        ],async campos=>{
            const datos={...campos,llaveros_contratados:Number(campos.llaveros_contratados)};
            const r=await conSesion(()=>org?logica.actualizarOrganizacion(Sesion.token(),{...datos,id_organizacion:org.id_organizacion}):logica.registrarOrganizacion(Sesion.token(),datos));
            await PanelAdmin.cargar();mensaje(r.mensaje);
        },org||{},org?'Cambiar el correo de contacto no cambia la cuenta de acceso ya existente.':'El responsable recibirá un enlace para establecer su contraseña.');
    },
    /** Entrada: ninguna. Salida: resumen de pendientes y últimos mensajes sin duplicar la bandeja completa. */
    async consultas() {
        const {hilos}=await conSesion(()=>logica.listarHilos(Sesion.token()));
        for(const [id,datos] of [['consultas-pendientes',hilos.filter(h=>h.estado==='abierto').slice(0,3)],['consultas-ultimas',[...hilos].sort((a,b)=>b.actualizado_en.localeCompare(a.actualizado_en)).slice(0,3)]]){
            const ul=elemento(id);ul.replaceChildren();for(const h of datos){const li=document.createElement('li'),a=document.createElement('a');a.href=url('/panel/admin/consultas')+'?consulta='+h.id_hilo;a.textContent=h.asunto;a.append(parrafo(h.organizacion_contacto,'subtitulo'));li.append(a);ul.append(li);}if(!datos.length)ul.append(parrafo('No hay consultas.','subtitulo'));
        }
    }
};
(async()=>{
    const u=await exigirPanel(['proveedor']);if(!u)return;
    elemento('nombre-cuenta').textContent=u.nombre;elemento('salir').addEventListener('click',cerrarSesion);
    elemento('cargando-admin').hidden=true;elemento('panel-admin').hidden=false;
    const vista=document.body.dataset.vista;
    if(vista==='inicio')elemento('saludo').textContent='Hola, '+u.nombre;
    if(vista==='soporte'){await Soporte.montar(elemento('soporte'),true);return;}
    elemento('crear-organizacion')?.addEventListener('click',()=>PanelAdmin.editar());
    elemento('buscar-admin')?.addEventListener('input',PanelAdmin.mostrar);elemento('buscar-organizacion')?.addEventListener('click',PanelAdmin.mostrar);
    try{await PanelAdmin.cargar();if(vista==='inicio')await PanelAdmin.consultas();}catch(e){mensaje(e.message,true);}
})();
