# Diseño de tests

## Responsabilidad y estructura

Las entradas de `src/tests/*-test.php` ejecutan suites por responsabilidad. Los escenarios están en `casos/`; `apoyo/` contiene el ejecutor, SQLite y utilidades MySQL/HTTP. `ejecutar-tests.php` lanza cada suite en otro proceso para aislar funciones, variables y códigos de salida. Los ejemplos JSON y `endpoints.http` siguen siendo recursos manuales. `preparar-android.php` prepara fixtures para Android; no ejecuta tests.

Cada archivo PHP conserva la cabecera de responsabilidad, fecha, autores del equipo y aportación. Las funciones compartidas documentan entradas, salida y propósito. Los nombres de escenarios describen el comportamiento esperado; las aserciones explican qué no coincide.

| Entrada PHP | Escenarios / archivos evaluados | Entorno |
| --- | --- | --- |
| `logica-negocio-test.php` | `LogicaNegocio.php`: foto, asignación del trabajador, historial, mapa y aislamiento | SQLite en memoria |
| `logica-negocio-test.php --mysql` | Añade sesión y guardado directo de lecturas con comprobación en MySQL | MySQL local |
| `validaciones-test.php` | `Apoyo.php`: O3, temperatura, GPS, tipos, unidades y fechas | PHP |
| `correo-test.php` | `Correo.php`: plantillas, enlaces, escape y alternativas MIME | PHP, sin entrega real |
| `administracion-test.php` | `LogicaNegocio.php`: organizaciones, responsables, límites e inventario | MySQL local |
| `administracion-test.php --http` | Añade rutas administrativas de `ServidorRest.php` | MySQL y HTTP local |
| `organizacion-test.php` | `LogicaNegocio.php`: parques, cupos, responsables y separación de organizaciones | MySQL local |
| `jefe-parque-test.php` | `LogicaNegocio.php`: trabajadores, inventario, exclusividad y liberación | MySQL local |
| `soporte-test.php` | `LogicaNegocio.php`: consultas, mensajes, permisos, cierre y buzón | MySQL local |
| `recorrido-integracion-test.php` | Negocio, REST, `Correo.php`, `Apoyo.php`, router, web y esquema real | MySQL y HTTP local |
| `web-test.php` | `LogicaFake.js` y `mediciones.js`: transporte, errores, manchas y niveles | PHP y Node.js |

Los tests de componentes JavaScript se conservan en `casos/web/` y se invocan desde PHP con Node; reescribir sus fórmulas en PHP no comprobaría el código JavaScript que utiliza la web. Los tests Android siguen en sus carpetas originales.

## Cobertura de funciones del negocio

Estas suites llaman al código real. Esta tabla indica dónde se ejercitan las responsabilidades; no afirma cobertura del 100 % de líneas, ramas o concurrencia.

| Funciones públicas de `LogicaNegocio` | Suite principal |
| --- | --- |
| `__construct` | Todas las suites de negocio |
| `actualizarFotoPerfil`, `vincularLlavero`, `desvincularLlavero` | Lógica de negocio: perfil/llavero |
| `historialMediciones`, `historialDelParque` | Lógica de negocio: historial/mapa |
| `iniciarSesion`, `autenticar`, `consultarSesion`, `cerrarSesion` | Lógica `--mysql`; integración: sesiones/revocación |
| `guardarMedicion`, `ultimaMedicion` | Lógica `--mysql`; integración: O3, temperatura e histórico |
| `organizacionesAdmin`, `registrarOrganizacion`, `llaverosAdmin`, `registrarLlaveroAdmin` | Administración; contrato REST con `--http` |
| `parquesOrganizacion`, `crearParqueOrganizacion`, `actualizarParqueOrganizacion`, `eliminarParqueOrganizacion`, `cambiarCupoOrganizacion` | Organización: parques/cupos |
| `jefesParqueOrganizacion`, `crearJefeParqueOrganizacion`, `desactivarJefeParqueOrganizacion` | Organización: responsables |
| `trabajadoresDelParque`, `llaverosDelParque`, `asignarLlaveroDelParque`, `liberarLlaveroDelParque`, `desactivarTrabajadorDelParque` | Jefe de parque: cuentas/inventario |
| `registrarTrabajador`, `cambiarContrasena` | Integración: alta/primer acceso |
| `solicitarRecuperacion`, `restablecerContrasena` | Integración: respuesta genérica/tokens |
| `limitar`, `registrarSolicitud` | Integración: límites/contacto |
| `listarHilos`, `crearHilo`, `verHilo`, `responderHilo`, `cambiarEstadoHilo` | Soporte |

## Recorrido de integración

El antiguo monolito se divide en escenarios breves: datos, sesiones, ozono, temperatura, orden del histórico, alta de trabajadores, primer acceso, respuesta de recuperación, uso/caducidad de tokens, revocación, rutas privadas, límites, contacto y recursos públicos.

Los casos comparten un contexto explícito. Se comprueba que existan sus datos previos y se informa `[OMITIDO]` si faltan. Un escenario registra su primer fallo; los demás siguen ejecutándose. La recuperación de tokens prepara su propia solicitud para no depender de que pase la comparación de respuesta genérica.

El recorrido es captura/enlace de una lectura → envío HTTP → persistencia → consulta. El inicio/finalización de rutas físicas se almacena en Android y se verifica en ese módulo, no se simula como una API de rutas inexistente.

## Salida y aceptación

- `[OK]`: el escenario terminó sin errores; incluye número de aserciones y duración.
- `[FALLO]`: muestra expectativa, causa y archivo/línea. Las excepciones de dominio incluyen su código. Los avisos de PHP también se informan como fallos.
- `[OMITIDO]`: no pudo ejecutarse por una dependencia de datos fallida; no se cuenta como superado.
- Resumen separado de comprobaciones correctas/fallidas y escenarios correctos/fallidos/omitidos, con tiempo. Salidas de proceso `0`, `1` y `2` respectivamente; el agregador propaga los fallos de las suites.

Una aserción es una comprobación, no una historia de usuario completa. El número de aserciones puede aumentar aunque el número de escenarios sea el mismo. Un fallo detiene solo ese escenario, por lo que su contador refleja lo realmente ejecutado.

## Aislamiento y límites

Las pruebas MySQL exigen `environment=local`, DSN de localhost con base terminada en `_test`, URL HTTP local y `mail_transport=file`. Se rechaza una configuración ajena antes de escribir fixtures. No se realizan peticiones a Plesk ni envíos de correo real. Las contraseñas y tokens de fixtures no se imprimen.

Cada ejecución usa identificadores nuevos. Conserva los registros ficticios para inspección; únicamente algún caso elimina su propio fixture temporal. No elimina bases ni datos previos. Las peticiones usan una IP de origen de loopback distinta por tanda para no agotar el límite por IP al repetirlas; no se vacía LIMITES ni se modifica el limitador real. La entrega de correos procesa el buzón de pruebas: usar una base/buzón exclusivos y ejecutar secuencialmente. SQLite adapta `FOR UPDATE`, por lo que no demuestra bloqueos, concurrencia ni integridad MySQL; las suites MySQL complementan esas pruebas.

El caso administrativo que espera `ESQUEMA_PARQUE_REQUERIDO` verifica el bloqueo actual del esquema, no un alta HU-02 exitosa sin parque. La recuperación exige la respuesta genérica de HU-21: el mismo HTTP 202 y mensaje para cuentas activas, inexistentes o desactivadas. Las cuentas inexistentes o desactivadas no generan tokens ni correos; los formatos de correo inválidos siguen rechazándose.

La ejecución completa y los comandos de preparación, servidor y terminales están en [Pruebas y aceptación del README](../README.md#pruebas-y-aceptación). Las pruebas instrumentadas y las comprobaciones físicas BLE/GPS/huella requieren un dispositivo; aquí no se inicia ningún emulador.

## Correspondencia con los archivos anteriores

| Entrada anterior | Ubicación actual |
| --- | --- |
| `validacion.php` | `validaciones-test.php` y `casos/validacion/` |
| `perfil-llavero.php`, `historial.php`, `mapa.php` | `logica-negocio-test.php` y `casos/logica/` |
| `correo.php` | `correo-test.php` y `casos/correo/` |
| `admin-hu01-hu02.php` | `administracion-test.php` y `casos/admin/` |
| `organizacion.php` | `organizacion-test.php` y `casos/organizacion/` |
| `estado-trabajador.php` | `jefe-parque-test.php` y `casos/jefe/` |
| `integracion.php` | Se conserva como entrada breve a `recorrido-integracion-test.php` y `casos/integracion/` |
| `logica-fake.test.cjs`, `mapa.test.cjs` | `web-test.php` y `casos/web/` |

## Verificación inicial del 09/12/2026 (antes de corregir recuperación)

Se ejecutó `php src/tests/ejecutar-tests.php --integracion --web` con PHP, Node y MySQL locales: **8 suites correctas y 1 con fallo**, sin escenarios omitidos. Dentro de integración pasan 15 escenarios y falla 1; los ocho tests JavaScript pasan.

| Comprobación | Resultado |
| --- | --- |
| Validaciones, lógica directa (incluyendo `--mysql`) y correo | Correctas |
| Administración (incluyendo REST), organización y jefe de parque | Correctas |
| Soporte y componentes web | Correctos |
| Recorrido de integración | Falla únicamente la respuesta genérica de recuperación |
| Sintaxis de los 46 archivos PHP de tests | Sin errores |
| Ejecutor: fallo intencionado, continuación y omisiones | Verificados códigos 1 y 2, sin falsos éxitos |
| Protección del entorno | Una configuración sin sufijo `_test` se rechaza antes de conectar |

**Fallo de negocio detectado:** `POST /api/v1/recuperaciones` devuelve HTTP 404 / `CUENTA_NO_EXISTE` para un correo inexistente. HU-21 y la prueba original exigen HTTP 202 y respuesta genérica para no revelar cuentas. La expectativa se conserva y no se modifica `LogicaNegocio.php` en esta reorganización.

Se adaptaron fixtures obsoletos: columna `tipo` del historial SQLite, contraseña de recuperación conforme a la validación actual, lectura de correos MIME y expectativa HTTP 403 para cuentas desactivadas. Se prepararon las tablas de soporte en la base **local de pruebas** mediante la migración existente. Se aisló la IP de origen local de cada tanda para que repetir las pruebas no agote el límite de intentos de otra ejecución. No se modificaron producción, Android ni hardware; no hubo commit, push ni merge.

## Arranque sencillo y lectura del resumen

En este equipo, `apoyo/EntornoLocal.php` detecta la configuración existente en `%LOCALAPPDATA%/SENDA/integracion-local`. Si la terminal principal no define `SENDA_CONFIG`, utiliza `config-test.php` y relanza el proceso PHP con `php-test.ini` cuando no se ha indicado otro INI mediante `PHPRC`. Conserva argumentos, salida y código de error; no arranca servicios ni modifica la aplicación. La configuración explícita tiene prioridad. En equipos sin esa instalación se conserva la configuración manual.

Basta arrancar los servidores en otra terminal con el bloque del README y ejecutar `php src/tests/integracion.php` en la principal. Las demás suites también detectan el mismo entorno local. El antiguo archivo monolítico no vuelve: la entrada solo carga los escenarios reorganizados.

El resumen distingue escenarios de comprobaciones. Una comparación booleana incrementa las comprobaciones realizadas y, si falla, las fallidas. Las correctas son las realizadas menos las fallidas. Un error PHP o una excepción puede hacer fallar un escenario sin haber llegado a una comparación; ese fallo se muestra en su propio apartado y sigue produciendo código de salida 1.

### Comprobación del arranque simplificado (antes de corregir recuperación)

Se ejecutaron `php src/tests/correo-test.php`, `php src/tests/ejecutar-tests.php` y `php src/tests/integracion.php` desde procesos sin `PHPRC` ni `SENDA_CONFIG`, con los servidores locales ya activos. La detección automática funcionó. Las suites sin servidor pasaron; integración mantuvo únicamente el fallo conocido de respuesta genérica de recuperación: 350 comprobaciones correctas y 1 fallida, agrupadas en 15 escenarios correctos y 1 fallido. El bloque de arranque del README también se comprobó con el analizador de PowerShell.

### Comprobación del resumen

Correo mostró 11 comprobaciones correctas y 1 escenario correcto. Un fallo intencionado del ejecutor confirmó el recuento separado de comparaciones correctas/fallidas, la continuación de escenarios y la salida 1. También se verificó que una configuración explícita no se sustituye por la detección local.

## Corrección de recuperación y verificación final del 09/12/2026

Se corrigió `solicitarRecuperacion` en `LogicaNegocio.php`: los correos con formato válido reciben HTTP 202 y el mismo mensaje, exista o no una cuenta activa. Solo se crea token y correo para una cuenta activa de una organización autorizada. La recuperación no depende de una consulta DNS para decidir su respuesta pública; el formato sigue validándose y los correos mal formados siguen devolviendo 422.

La regresión comprueba correos inexistentes (también con dominio no entregable), cuentas desactivadas, ausencia de tokens/correos adicionales, enlaces de un solo uso y caducidad. La cuenta desactivada permanece desactivada.

### Integración

`php src/tests/integracion.php`: **365 comprobaciones correctas, 16 escenarios correctos, 0 fallos y 0 omitidos**, salida 0.

### Ejecución completa

`php src/tests/ejecutar-tests.php --integracion --web`: **9 suites correctas, 0 fallidas y 0 omitidas**, salida 0. Incluye los ocho tests JavaScript correctos. Los resultados con fallo de las secciones anteriores describen el estado previo a esta corrección.

### Documentación Android

El README explica cómo abrir `src/android`, sincronizar Gradle, localizar `app/src/test/java`, ejecutar `QrLlaveroParserTest` o una carpeta mediante clic derecho y Run, y consultar los resultados en la ventana Run. Distingue los tests instrumentados de `app/src/androidTest/java`, que requieren seleccionar el Xiaomi conectado. No se inició un emulador ni se ejecutaron pruebas instrumentadas para esta corrección PHP.

## Ampliación de pruebas de paneles (09/12/2026)

`php src/tests/paneles-test.php` añade comprobaciones directas de edición y baja de organizaciones, reasignación y estado de jefes, guardabosques por organización, GPS, distancia, idempotencia y autorización de recorridos. Usa MySQL local (40 comprobaciones en 4 escenarios).

`casos/paneles/rutas-http.php`, incluido en la integración completa, comprueba POST /recorridos, reintentos, detalle y denegación de acceso de otro parque o rol. El test completo de integración alcanza 396 comprobaciones en 17 escenarios, todas correctas.

La ejecución completa incorpora 10 suites y los 8 tests JavaScript. Android ejecuta 42 tests JVM Debug y 42 Release. No se ejecutan pruebas instrumentadas ni de hardware; no se inicia emulador. La revisión de navegador en Plesk y sus límites se documentan en `web_design.md`.
