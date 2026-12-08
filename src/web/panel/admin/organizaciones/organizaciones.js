/* HU-01. Listado, indicadores, ficha y alta mediante LogicaFake. */
'use strict';
const OrganizacionesAdmin = {
    iniciar() {
        elemento('form-organizacion').addEventListener('submit', evento => Admin.registrar(evento, datos =>
            conSesion(() => logica.registrarOrganizacion(Sesion.token(), {
                nombre: datos.get('nombre'), email_contacto: datos.get('email_contacto'),
                llaveros_contratados: Number(datos.get('llaveros_contratados')),
                nombre_responsable: datos.get('nombre_responsable'), correo_responsable: datos.get('correo_responsable'),
                contrasena_inicial: datos.get('contrasena_inicial'),
            }))));
    },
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
