# Diseño de frontend_business_logic

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

`LogicaFake.js` conserva el nombre histórico del proxy y no produce datos ficticios. Su interfaz pública reproduce operaciones de negocio; `#pedir` centraliza URL base, método, Bearer, JSON y traducción de fallos. Las pantallas no abren PDO ni acceden directamente a MySQL.

**Entrada:** token cuando la operación requiere sesión y datos/filtros del contrato. **Salida:** promesa con `data` o error con estado HTTP, código y campos. Respuesta ilegible o fallo de red no se convierte en confirmación. Los identificadores y parámetros se validan/codifican antes de construir URL.

Las operaciones incluyen sesiones, perfil/contraseña, altas y estado de cuentas, organizaciones, parques/cupos, llaveros, trabajadores, historial, estadísticas, recorridos, consultas y asistente. Vincular es una operación de dominio; cambiar el texto de un botón no cambia su endpoint histórico `asignar`.

**Prueba:** src/tests/casos/web/logica-fake.test.cjs comprueba método, token, cuerpo, confirmación y errores. La validación y autorización definitiva siguen en el servidor.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Operaciones implementadas

| Archivo / operación | Responsabilidad |
|---|---|
| LogicaFake.js · `cambiarCuentaOrganizacion` | Invoca la operación remota /admin/organizaciones/cuenta y propaga su respuesta o error al llamador. |
| LogicaFake.js · `actualizarOrganizacion` | Invoca la operación remota /admin/organizaciones/editar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `eliminarOrganizacion` | Invoca la operación remota /admin/organizaciones/eliminar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `actualizarJefeParqueOrganizacion` | Invoca la operación remota /organizacion/jefes-parque/editar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `eliminarJefeParqueOrganizacion` | Invoca la operación remota /organizacion/jefes-parque/eliminar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `guardabosquesOrganizacion` | Invoca la operación remota /organizacion/guardabosques y propaga su respuesta o error al llamador. |
| LogicaFake.js · `guardarRecorrido` | Invoca la operación remota /recorridos y propaga su respuesta o error al llamador. |
| LogicaFake.js · `recorridosDelParque` | Invoca la operación remota /parque/rutas? y propaga su respuesta o error al llamador. |
| LogicaFake.js · `verRecorrido` | Invoca la operación remota /parque/rutas/ y propaga su respuesta o error al llamador. |
| LogicaFake.js · `resumenOrganizacion` | Invoca la operación remota /organizacion/resumen y propaga su respuesta o error al llamador. |
| LogicaFake.js · `organizacionesAdmin` | Invoca la operación remota /admin/organizaciones y propaga su respuesta o error al llamador. |
| LogicaFake.js · `registrarOrganizacion` | Invoca la operación remota /admin/organizaciones y propaga su respuesta o error al llamador. |
| LogicaFake.js · `llaverosAdmin` | Invoca la operación remota /admin/llaveros y propaga su respuesta o error al llamador. |
| LogicaFake.js · `parquesOrganizacion` | Invoca la operación remota /organizacion/parques y propaga su respuesta o error al llamador. |
| LogicaFake.js · `crearParqueOrganizacion` | Invoca la operación remota /organizacion/parques y propaga su respuesta o error al llamador. |
| LogicaFake.js · `actualizarParqueOrganizacion` | Invoca la operación remota /organizacion/parques/editar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `eliminarParqueOrganizacion` | Invoca la operación remota /organizacion/parques/eliminar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `cambiarCupoOrganizacion` | Invoca la operación remota /organizacion/llaveros/cupo y propaga su respuesta o error al llamador. |
| LogicaFake.js · `jefesParqueOrganizacion` | Invoca la operación remota /organizacion/jefes-parque y propaga su respuesta o error al llamador. |
| LogicaFake.js · `crearJefeParqueOrganizacion` | Invoca la operación remota /organizacion/jefes-parque y propaga su respuesta o error al llamador. |
| LogicaFake.js · `desactivarJefeParqueOrganizacion` | Invoca la operación remota /organizacion/jefes-parque/desactivar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `registrarLlaveroAdmin` | Invoca la operación remota /admin/llaveros y propaga su respuesta o error al llamador. |
| LogicaFake.js · `constructor` | Construye la instancia con las dependencias recibidas y prepara su estado inicial. |
| LogicaFake.js · `iniciarSesion` | Invoca la operación remota /sesiones y propaga su respuesta o error al llamador. |
| LogicaFake.js · `consultarSesion` | Invoca la operación remota /sesiones/actual y propaga su respuesta o error al llamador. |
| LogicaFake.js · `cerrarSesion` | Invoca la operación remota /sesiones/actual y propaga su respuesta o error al llamador. |
| LogicaFake.js · `ultimaMedicion` | Invoca la operación remota /parques/ y propaga su respuesta o error al llamador. |
| LogicaFake.js · `registrarTrabajador` | Invoca la operación remota /trabajadores y propaga su respuesta o error al llamador. |
| LogicaFake.js · `cambiarContrasena` | Invoca la operación remota /usuarios/actual/contrasena y propaga su respuesta o error al llamador. |
| LogicaFake.js · `solicitarRecuperacion` | Invoca la operación remota /recuperaciones y propaga su respuesta o error al llamador. |
| LogicaFake.js · `restablecerContrasena` | Invoca la operación remota /recuperaciones/confirmacion y propaga su respuesta o error al llamador. |
| LogicaFake.js · `registrarSolicitud` | Invoca la operación remota /solicitudes y propaga su respuesta o error al llamador. |
| LogicaFake.js · `listarHilos` | Soporte técnico: consultas del usuario (o todas, si es técnico), opcionalmente por estado. |
| LogicaFake.js · `crearHilo` | Soporte técnico: abre una consulta nueva { asunto, mensaje }. |
| LogicaFake.js · `verHilo` | Soporte técnico: consulta con toda la conversación. |
| LogicaFake.js · `llaverosDelParque` | Invoca la operación remota /parque/llaveros y propaga su respuesta o error al llamador. |
| LogicaFake.js · `liberarLlaveroDelParque` | Invoca la operación remota /parque/llaveros/liberar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `asignarLlaveroDelParque` | Invoca la operación remota /parque/llaveros/asignar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `trabajadoresDelParque` | Invoca la operación remota /parque/trabajadores y propaga su respuesta o error al llamador. |
| LogicaFake.js · `desactivarTrabajadorDelParque` | Invoca la operación remota /parque/trabajadores/desactivar y propaga su respuesta o error al llamador. |
| LogicaFake.js · `historialDelParque` | Invoca la operación remota /parque/mediciones? y propaga su respuesta o error al llamador. |
| LogicaFake.js · `responderHilo` | Soporte técnico: añade una respuesta { texto }. |
| LogicaFake.js · `cambiarEstadoHilo` | Soporte técnico (solo técnico): cierra o reabre { estado: 'cerrado' \| 'abierto' }. |
| LogicaFake.js · `preguntarAsistente` | Asistente ambiental: { pregunta, historial: [{ rol: 'usuario'\|'asistente', texto }] } → { respuesta, modo, fuentes }. |
| LogicaFake.js · `#pedir` | Devuelve contenido.data calculado a partir del estado y parámetros actuales. |

## Referencias de implementación

- [Código del componente](../src/frontend_business_logic/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/frontend_business_logic_prompt.md).
