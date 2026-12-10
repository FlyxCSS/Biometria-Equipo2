
/*
 * Nombre: organizaciones.js
 * Descripción: Conecta el formulario y listado administrativos de organizaciones del panel heredado.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de organizaciones con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
/* HU-01. Listado, indicadores, ficha y alta mediante LogicaFake. */
'use strict';
const OrganizacionesAdmin = {
    /** --------------------
     * Diseño lógico: ninguna --> iniciar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Conecta formularios y filtros y carga los datos de organizaciones.
     * -------------------- */
    iniciar() {
        elemento('form-organizacion').addEventListener('submit', evento => Admin.registrar(evento, datos =>
            conSesion(() => logica.registrarOrganizacion(Sesion.token(), {
                nombre: datos.get('nombre'), email_contacto: datos.get('email_contacto'),
                llaveros_contratados: Number(datos.get('llaveros_contratados')),
                nombre_responsable: datos.get('nombre_responsable'), correo_responsable: datos.get('correo_responsable'),
                contrasena_inicial: datos.get('contrasena_inicial'),
            }))));
    },
    /** --------------------
     * Diseño lógico: ninguna --> mostrar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Aplica la búsqueda y construye las filas y acciones de organizaciones.
     * -------------------- */
    mostrar() {
        const r = Admin.resumen;
        Admin.metrica('organizaciones', r.organizaciones, `${r.activas} activas · Con acceso`);
        Admin.metrica('activas', r.activas, 'Con acceso');
        Admin.metrica('contratados', r.contratados, 'Capacidad total');
        Admin.metrica('registrados', r.registrados, 'Inventario global');
        const consulta = elemento('buscar-admin').value.trim().toLocaleLowerCase('es');
        const filas = elemento('filas-admin'); filas.replaceChildren();
        for (const o of Admin.organizaciones) {
            const id = 'ORG-' + String(o.id_organizacion).padStart(3, '0');
            if (![id, o.nombre, o.email_contacto].join(' ').toLocaleLowerCase('es').includes(consulta)) continue;
            filas.append(Admin.fila([id, o.nombre, o.email_contacto, `${o.llaveros_registrados} / ${o.llaveros_contratados}`,
                Admin.estado(o.estado === 'activo'), Admin.ficha(o.nombre, {ID: id, Contacto: o.email_contacto, Estado: o.estado, Registrados: o.llaveros_registrados, Contratados: o.llaveros_contratados})]));
        }
        elemento('aviso-listado').textContent = filas.childElementCount ? `${filas.childElementCount} organizaciones` : consulta ? 'No hay organizaciones que coincidan con tu búsqueda.' : 'Todavía no hay organizaciones registradas.';
    },
};
