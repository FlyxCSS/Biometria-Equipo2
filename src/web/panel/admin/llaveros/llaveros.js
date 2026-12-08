/* HU-02. Inventario y solicitud de registro por organización. */
'use strict';
const LlaverosAdmin = {
    opciones(select, filas, clave, vacia) {
        const valor = select.value;
        select.replaceChildren(new Option(vacia, ''));
        filas.forEach(f => select.add(new Option(f.nombre, String(f[clave]))));
        select.value = filas.some(f => String(f[clave]) === valor) ? valor : '';
    },
    actualizarSelectores() {
        LlaverosAdmin.opciones(elemento('filtro-organizacion'), Admin.organizaciones, 'id_organizacion', 'Todas las organizaciones');
        LlaverosAdmin.opciones(elemento('admin-id_organizacion'), Admin.organizaciones, 'id_organizacion', 'Selecciona una organización');
        LlaverosAdmin.cupo();
    },
    prepararAlta() {
        elemento('admin-id_organizacion').value = elemento('filtro-organizacion').value;
        LlaverosAdmin.cupo();
    },
    cupo() {
        const id = Number(elemento('admin-id_organizacion').value), o = Admin.organizaciones.find(o => o.id_organizacion === id);
        elemento('cupo-organizacion').textContent = !o ? 'Selecciona la organización del dispositivo.' :
            `${o.llaveros_registrados} / ${o.llaveros_contratados} registrados · ${Math.max(0, o.llaveros_contratados - o.llaveros_registrados)} pendientes de registrar`;
    },
    iniciar() {
        elemento('filtro-organizacion').addEventListener('change', LlaverosAdmin.mostrar);
        elemento('admin-id_organizacion').addEventListener('change', LlaverosAdmin.cupo);
        elemento('form-llavero').addEventListener('submit', evento => Admin.registrar(evento, datos =>
            conSesion(() => logica.registrarLlaveroAdmin(Sesion.token(), {
                id_llavero: datos.get('id_llavero'), identificador_ble: datos.get('identificador_ble'),
                id_organizacion: Number(datos.get('id_organizacion')),
            }))));
    },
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
