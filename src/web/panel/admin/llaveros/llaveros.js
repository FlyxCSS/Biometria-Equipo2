
/*
 * Nombre: llaveros.js
 * Descripción: Gestiona el formulario de registro de dispositivos y los selectores y cupos del catálogo administrativo heredado.
 * Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
 * Fecha: 10/12/2026
 * Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
 * Aportación: Integración de llaveros con sus consumidores de SENDA y documentación de sus entradas, resultados y errores.
 */
/* HU-02. Inventario y solicitud de registro por organización. */
'use strict';
const LlaverosAdmin = {
    /** --------------------
     * Diseño lógico: select, filas, clave, vacia --> opciones() --> Ninguna (sin valor de retorno).
     * Entrada: select, filas, clave, vacia.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Reconstruye las opciones del selector conservando una selección todavía válida de llaveros del administrador.
     * -------------------- */
    opciones(select, filas, clave, vacia) {
        const valor = select.value;
        select.replaceChildren(new Option(vacia, ''));
        filas.forEach(f => select.add(new Option(f.nombre, String(f[clave]))));
        select.value = filas.some(f => String(f[clave]) === valor) ? valor : '';
    },
    /** --------------------
     * Diseño lógico: ninguna --> actualizarSelectores() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Actualiza selectores y cupo según la organización elegida de llaveros del administrador.
     * -------------------- */
    actualizarSelectores() {
        LlaverosAdmin.opciones(elemento('filtro-organizacion'), Admin.organizaciones, 'id_organizacion', 'Todas las organizaciones');
        LlaverosAdmin.opciones(elemento('admin-id_organizacion'), Admin.organizaciones, 'id_organizacion', 'Selecciona una organización');
        LlaverosAdmin.cupo();
    },
    /** --------------------
     * Diseño lógico: ninguna --> prepararAlta() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Selecciona la organización del formulario y actualiza su cupo disponible de llaveros del administrador.
     * -------------------- */
    prepararAlta() {
        elemento('admin-id_organizacion').value = elemento('filtro-organizacion').value;
        LlaverosAdmin.cupo();
    },
    /** --------------------
     * Diseño lógico: ninguna --> cupo() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Calcula el número de dispositivos que todavía permite registrar el contrato de llaveros del administrador.
     * -------------------- */
    cupo() {
        const id = Number(elemento('admin-id_organizacion').value), o = Admin.organizaciones.find(o => o.id_organizacion === id);
        elemento('cupo-organizacion').textContent = !o ? 'Selecciona la organización del dispositivo.' :
            `${o.llaveros_registrados} / ${o.llaveros_contratados} registrados · ${Math.max(0, o.llaveros_contratados - o.llaveros_registrados)} pendientes de registrar`;
    },
    /** --------------------
     * Diseño lógico: ninguna --> iniciar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Conecta formularios y filtros y carga los datos de llaveros del administrador.
     * -------------------- */
    iniciar() {
        elemento('filtro-organizacion').addEventListener('change', LlaverosAdmin.mostrar);
        elemento('admin-id_organizacion').addEventListener('change', LlaverosAdmin.cupo);
        elemento('form-llavero').addEventListener('submit', evento => Admin.registrar(evento, datos =>
            conSesion(() => logica.registrarLlaveroAdmin(Sesion.token(), {
                id_llavero: datos.get('id_llavero'), identificador_ble: datos.get('identificador_ble'),
                id_organizacion: Number(datos.get('id_organizacion')),
            }))));
    },
    /** --------------------
     * Diseño lógico: ninguna --> mostrar() --> Ninguna (sin valor de retorno).
     * Entrada: ninguna.
     * Salida: Ninguna (sin valor de retorno).
     * Descripción: Aplica la búsqueda y construye las filas y acciones de llaveros del administrador.
     * -------------------- */
    mostrar() {
        const id = Number(elemento('filtro-organizacion').value), o = Admin.organizaciones.find(o => o.id_organizacion === id);
        const contratados = o ? o.llaveros_contratados : Admin.resumen.contratados;
        const registrados = o ? o.llaveros_registrados : Admin.resumen.registrados;
        Admin.metrica('contratados', contratados, o?.nombre || 'Todas las organizaciones');
        Admin.metrica('registrados', registrados, `De ${contratados} contratados`);
        Admin.metrica('pendientes', Math.max(0, contratados - registrados), 'Pendientes de registrar');
        const consulta = elemento('buscar-admin').value.trim().toLocaleLowerCase('es'), filas = elemento('filas-admin');
        filas.replaceChildren();
        for (const l of Admin.llaveros) {
            if (id && l.id_organizacion !== id) continue;
            if (![l.id_llavero, l.identificador_ble].join(' ').toLocaleLowerCase('es').includes(consulta)) continue;
            filas.append(Admin.fila([l.id_llavero, l.identificador_ble, l.organizacion, Admin.estado(l.estado),
                Admin.ficha(l.id_llavero, {Bluetooth: l.identificador_ble, Organización: l.organizacion, Estado: l.estado ? 'Activo' : 'Inactivo'})]));
        }
        elemento('aviso-listado').textContent = filas.childElementCount ? `${filas.childElementCount} llaveros` : consulta ? 'No hay llaveros que coincidan con tu búsqueda.' : 'Todavía no hay llaveros registrados en esta selección.';
    },
};
