# HU-01 y HU-02: estado del panel administrador

## HU-01

El panel usa el rol interno `proveedor` y muestra «Administrador de SENDA». El listado, la búsqueda y los indicadores se alimentan de `/api/v1/admin/organizaciones`. El alta crea en una transacción la organización, la cuenta inicial del responsable y el correo pendiente. El identificador de organización lo genera la base de datos. El responsable sigue el mecanismo existente de contraseña inicial y cambio obligatorio.

## HU-02

El inventario, el filtro por organización, la búsqueda y los indicadores consultan datos reales. El formulario recoge identificador de llavero, identificador BLE y organización. El servidor comprueba permisos, formato, existencia de la organización, duplicados y cupo contratado. Bloquea la fila de la organización durante la comprobación del cupo.

**Bloqueo de alta:** `LLAVEROS.id_parque` es `NOT NULL` y la clave foránea exige que el parque pertenezca a la organización. HU-02 solo autoriza vincular el llavero a una organización; elegir o crear un parque pertenece a otro flujo. Por ello, toda solicitud que supera las validaciones anteriores termina en HTTP 409, código `ESQUEMA_PARQUE_REQUERIDO`, sin insertar un llavero. La interfaz muestra esta incompatibilidad en el formulario. No se ha modificado la base de datos ni se ha creado un parque ficticio.

Para completar el alta y probar la concurrencia de inserciones, el equipo debe decidir cómo representar un llavero contratado todavía no distribuido a un parque. Esa decisión requiere una solución de esquema o de flujo autorizada. Las pruebas de integración usan parques y llaveros exclusivamente como datos de prueba para verificar lectura, duplicados y cupo; no son parte del alta HU-02.

## Pruebas

- `php src/tests/web-test.php` desde la raíz del repositorio.
- `php -l` para los PHP editados y `node --check` para los JavaScript editados.
- `src/tests/administracion-test.php` necesita PDO MySQL/MariaDB, una base local cuyo nombre termine en `_test`, correo a archivos y, con `--http`, servidor REST local. No debe apuntarse a producción.
