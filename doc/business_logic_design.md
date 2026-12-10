# Diseño de business_logic

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

`LogicaNegocio` aplica permisos y reglas sobre la conexión PDO. `Apoyo.php` proporciona validaciones, configuración y ErrorDominio. `GestionPaneles` concentra edición, cuentas e inventario; `Recorridos` sincronización y consulta de rutas. `Correo.php` y `ClienteSmtp.php` gestionan el buzón transaccional. `Asistente.php` solo consulta herramientas autorizadas para responder.

**Roles:** proveedor administra organizaciones y responde consultas; organización gestiona sus parques y jefes; jefe administra trabajadores y llaveros de su parque; trabajador guarda y consulta sus medidas y recorridos. El servidor resuelve identidad y ámbito; nunca acepta de un cliente un rol o parque ajeno como autorización.

**Contrato e inventario:** pack 10/25/50 en la organización; cupos enteros de parques cuya suma no supera contrato. Crear organización no fabrica el pack completo. Completar un cupo conserva inventario del parque, distribuye dispositivos libres propios y genera solo el déficit. La numeración global considera identificadores y BLE S-numéricos, ignora SIM y serializa generación con bloqueo del rol proveedor. El contrato de organización bloquea el reparto. `asignados` en el contrato de parques significa inventario físico; `vinculados` cuenta filas con trabajador. No intercambiar ambos contadores.

**Cuenta y borrado:** activo/inactivo pertenece a USUARIOS; ORGANIZACIONES no tiene estado. Desactivar responsable revoca sus accesos, conservando datos y las cuentas de jefes/trabajadores. Reactivar una cuenta sin contraseña vuelve a encolar alta. Eliminar organización borra físicamente sus cuentas, parques, llaveros, mediciones, rutas y consultas de esas cuentas dentro de una transacción. Borrar un jefe retira físicamente su cuenta y dependencias; no equivale a desactivar. Eliminar un parque con referencias se rechaza.

**Lecturas:** O₃ entero 0..65535 ppb; temperatura -40..50 C con dos decimales; fecha UTC y GPS obligatorio en rango. Identidad `(fecha_hora,id_llavero,tipo)`: el reintento idéntico confirma duplicado y un contenido diferente genera conflicto. Vínculo 1:1, mismo parque y organización. Liberar conserva el histórico.

**Recuperación y correo:** hash de contraseña, token de enlace almacenado como hash, finalidad, caducidad y un uso. La respuesta uniforme a correos de formato válido evita enumerar cuentas; no acredita existencia del buzón. Alta/recuperación/respuesta encolan correo en la transacción y lo entregan fuera de ella. No se envía contraseña en claro. ErrorDominio transporta código, mensaje y campos; communication lo traduce a HTTP.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Operaciones implementadas

| Archivo / operación | Responsabilidad |
|---|---|
| Apoyo.php · `__construct` | Construye ErrorDominio. Reglas de negocio, autorización y persistencia de SENDA. |
| Apoyo.php · `configuracion` | Lee la configuración privada local, nunca servida por HTTP. |
| Apoyo.php · `conectar` | Abre MySQL con parámetros reales y fechas UTC. |
| Apoyo.php · `exigirCampos` | Rechaza campos ausentes y desconocidos para evitar contratos ambiguos. |
| Apoyo.php · `validarCorreo` | Valida el correo ASCII y respeta el tamaño del esquema del equipo. |
| Apoyo.php · `validarContrasena` | Impide contraseñas demasiado cortas o truncadas por bcrypt. |
| Apoyo.php · `validarCorreoEntregable` | Comprueba que el dominio del correo existe y admite correo (MX o A) antes de enviarle nada. |
| Apoyo.php · `fechaJson` | Conserva los milisegundos al responder a Android. |
| Apoyo.php · `validarMedicion` | Valida una captura geolocalizada O3 sin inventar ubicación ni unidad. |
| Asistente.php · `__construct` | Construye la instancia con las dependencias recibidas y prepara su estado inicial. |
| Asistente.php · `responder` | Valida la pregunta y el historial y responde con Claude o, sin clave, en modo de demostración. |
| Asistente.php · `conClaude` | Bucle de herramientas: ejecuta las propias en el servidor; la búsqueda web la ejecuta la API. |
| Asistente.php · `instrucciones` | Instrucciones del sistema: reglas de AGENTS.md + contexto de dominio de src/agente/context. |
| Asistente.php · `herramientas` | Herramientas disponibles para el rol del usuario (las demás no se ofrecen al modelo). |
| Asistente.php · `ejecutar` | Ejecuta una herramienta con los permisos del usuario; solo lectura. |
| Asistente.php · `estado` | Obtiene el estado ambiental accesible a la cuenta que pregunta. |
| Asistente.php · `ultimaMedicionParque` | Consulta la última lectura del parque autorizado del jefe. |
| Asistente.php · `misMediciones` | Consulta el historial propio del trabajador con sus filtros. |
| Asistente.php · `punto` | Coordenadas redondeadas a ~1 km antes de salir hacia una fuente externa. |
| Asistente.php · `openMeteo` | GET a Open-Meteo. La base es configurable para pruebas locales sin HTTPS. |
| Asistente.php · `calidadAire` | Obtiene el contexto de calidad del aire modelizado para una ubicación aproximada. |
| Asistente.php · `ozonoPorHoras` | Consulta la serie horaria modelizada de ozono del periodo solicitado. |
| Asistente.php · `tiempo` | Obtiene la meteorología de la ubicación aproximada autorizada. |
| Asistente.php · `anotarBusquedas` | Guarda los enlaces de la búsqueda web de la API para mostrarlos como fuentes. |
| Asistente.php · `demostracion` | Sin clave del modelo: detecta la intención por palabras clave y, si la pregunta es un. |
| Asistente.php · `datosPropios` | Datos propios según el rol, filtrados por periodo. Devuelve [texto, valor de referencia en ppb, cuándo]. |
| Asistente.php · `mayuscula` | Convierte a mayúscula la primera letra respetando la codificación UTF-8. |
| Asistente.php · `normalizar` | Minúsculas y sin tildes, para reconocer palabras escritas de cualquier forma. |
| Asistente.php · `temas` | Temas de una pregunta ya normalizada. |
| Asistente.php · `periodo` | Periodo pedido: [desde, hasta, nombre, franja horaria o null] en hora de Madrid; null si no hay. |
| Asistente.php · `ayuda` | Responde las dudas de uso incluidas en el catálogo local de ayuda. |
| Asistente.php · `ayudaApp` | Preguntas frecuentes sobre el uso de la app y la web. Devuelve null si la pregunta no es de uso. |
| Asistente.php · `preguntasFrecuentes` | Entradas de preguntas-frecuentes.json (vacío si falta o no es válido: el asistente sigue funcionando). |
| Asistente.php · `fecha` | Valida y normaliza la fecha que limita una consulta ambiental. |
| ClienteSmtp.php · `__construct` | Guarda servidor, puerto, seguridad y credenciales; no conecta hasta el primer envío. |
| ClienteSmtp.php · `enviar` | Envía un mensaje ya compuesto. Lanza ErrorSmtp con la respuesta del servidor si lo rechaza. |
| ClienteSmtp.php · `conectado` | Indica si la sesión sigue abierta y autenticada (un rechazo de un mensaje no la cierra). |
| ClienteSmtp.php · `cerrar` | Termina la sesión SMTP si está abierta. |
| ClienteSmtp.php · `__destruct` | Cierra la conexión SMTP al liberarse el cliente. |
| ClienteSmtp.php · `conectar` | Abre la conexión, negocia TLS y se autentica una sola vez por lote. |
| ClienteSmtp.php · `datos` | Cabeceras y cuerpo con CRLF y puntos escapados al inicio de línea. |
| ClienteSmtp.php · `orden` | Envía una orden y comprueba el código de respuesta. |
| ClienteSmtp.php · `respuesta` | Lee una respuesta (incluidas las multilínea) y lanza ErrorSmtp si el código no es el esperado. |
| Correo.php · `entregarCorreos` | Envía pendientes sin exponer tokens por la API; conserva fallos para reintentar. |
| Correo.php · `componerCorreo` | Convierte el texto guardado en un correo multiparte (texto + HTML con la imagen. |
| Correo.php · `plantillaCorreoHtml` | Plantilla HTML con tablas y estilos en línea (compatible con Gmail, Outlook y móvil). |
| GestionPaneles.php · `validarPackOrganizacion` | Devuelve $pack calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `completarInventario` | Inventario consecutivo sin parque; requiere transacción del llamador. |
| GestionPaneles.php · `distribuirInventario` | Asigna por orden los dispositivos libres de la organización. |
| GestionPaneles.php · `actualizarOrganizacion` | Devuelve ['mensaje'=>'Organización actualizada.'] calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `eliminarOrganizacion` | Devuelve ['mensaje'=>'Organización, cuentas y datos asociados eliminados definitivamente.'] calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `borrarCuentaDefinitiva` | Borra cuenta y dependencias; exige transacción exterior. |
| GestionPaneles.php · `cambiarCuentaOrganizacion` | Devuelve ['mensaje'=>$datos['activo']?'Cuenta reactivada.':'Cuenta desactivada.'] calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `idPanel` | Devuelve $id calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `actualizarJefeParqueOrganizacion` | Devuelve ['mensaje'=>'Jefe de parque actualizado.'] calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `eliminarJefeParqueOrganizacion` | Devuelve ['mensaje'=>'Cuenta eliminada definitivamente.'] calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `guardabosquesOrganizacion` | Devuelve ['trabajadores'=>$filas] calculado a partir del estado y parámetros actuales. |
| GestionPaneles.php · `resumenOrganizacion` | Devuelve ['parques'=>$parques,'semana'=>$serie] calculado a partir del estado y parámetros actuales. |
| LogicaNegocio.php · `idOrganizacionDelResponsable` | Exige rol de organización y devuelve su identificador autorizado. |
| LogicaNegocio.php · `parquesOrganizacion` | Lista parques propios con cupo, inventario y llaveros vinculados, y calcula el cupo contractual pendiente. |
| LogicaNegocio.php · `crearParqueOrganizacion` | Crea un parque propio y completa su inventario dentro del contrato en una transacción. |
| LogicaNegocio.php · `parqueDeOrganizacion` | Valida el identificador y rechaza parques ajenos a la organización. |
| LogicaNegocio.php · `validarCupo` | Exige un entero no negativo que quepa en el identificador del esquema. |
| LogicaNegocio.php · `bloquearContrato` | Lee el límite contratado bloqueando la organización hasta terminar la transacción. |
| LogicaNegocio.php · `validarReparto` | Impide reducir el cupo por debajo del inventario o superar el contrato al sumar otros parques. |
| LogicaNegocio.php · `cambiarCupoOrganizacion` | Actualiza únicamente el cupo del parque mediante la misma validación y distribución transaccional. |
| LogicaNegocio.php · `actualizarParqueOrganizacion` | Edita el parque propio, conserva llaveros existentes y completa el déficit de inventario. |
| LogicaNegocio.php · `eliminarParqueOrganizacion` | Borra el parque propio solo si sus relaciones no impiden el borrado. |
| LogicaNegocio.php · `jefesParqueOrganizacion` | Lista las cuentas de jefes de los parques de esta organización. |
| LogicaNegocio.php · `crearJefeParqueOrganizacion` | Crea una cuenta de jefe en un parque propio y encola el enlace para establecer contraseña. |
| LogicaNegocio.php · `desactivarJefeParqueOrganizacion` | Desactiva la cuenta de jefe propia y revoca sus credenciales de acceso. |
| LogicaNegocio.php · `organizacionesAdmin` | HU-01/02. Contexto proveedor --> organizaciones, parques y contadores reales. |
| LogicaNegocio.php · `textoAdmin` | Texto obligatorio limitado al esquema; errores asociados al campo de la GUI. |
| LogicaNegocio.php · `correoAdmin` | Normaliza y valida el correo del formulario administrativo. |
| LogicaNegocio.php · `registrarOrganizacion` | Proveedor + datos --> organización y responsable; alta y buzón en una transacción.  Crea la cuenta sin contraseña y prepara su enlace de activación de un solo uso. |
| LogicaNegocio.php · `llaverosAdmin` | Proveedor --> inventario completo. Los filtros de visualización no conceden permisos. |
| LogicaNegocio.php · `registrarLlaveroAdmin` | HU-02: valida la solicitud, pero el esquema actual impide el alta sin asignar parque.  Conserva el bloqueo de la organización para que las comprobaciones del cupo sean coherentes. |
| LogicaNegocio.php · `comprobarDuplicadoLlavero` | Rechaza identificadores de dispositivo o BLE ya registrados. |
| LogicaNegocio.php · `__construct` | Comparte una conexión y configuración entre operaciones. |
| LogicaNegocio.php · `consulta` | Ejecuta consultas preparadas, sin concatenar datos del usuario. |
| LogicaNegocio.php · `usuarioPublico` | Selecciona solo los campos que se pueden enviar al cliente. |
| LogicaNegocio.php · `limitar` | Cuenta intentos en una ventana de 15 minutos de forma atómica. |
| LogicaNegocio.php · `iniciarSesion` | Verifica la cuenta activa y crea una sesión opaca de duración limitada. |
| LogicaNegocio.php · `autenticar` | Comprueba caducidad, cuenta y organización en cada petición. |
| LogicaNegocio.php · `consultarSesion` | Devuelve el perfil actual sin volver a publicar el token. |
| LogicaNegocio.php · `cerrarSesion` | Elimina solo la sesión presentada por el cliente. |
| LogicaNegocio.php · `exigirRol` | Restringe operaciones de jefe o trabajador antes de consultar recursos. |
| LogicaNegocio.php · `actualizarFotoPerfil` | Devuelve ['foto_perfil' => $foto] calculado a partir del estado y parámetros actuales. |
| LogicaNegocio.php · `vincularLlavero` | Devuelve ['llavero' => $llavero['identificador_ble']] calculado a partir del estado y parámetros actuales. |
| LogicaNegocio.php · `desvincularLlavero` | Devuelve ['llavero' => null] calculado a partir del estado y parámetros actuales. |
| LogicaNegocio.php · `guardarMedicion` | Autoriza el llavero y guarda una sola vez la captura en su parque histórico. |
| LogicaNegocio.php · `llaverosDelParque` | Lista el inventario del jefe y el trabajador asociado a cada llavero. |
| LogicaNegocio.php · `trabajadoresDelParque` | Devuelve el nombre del parque y las cuentas de trabajadores que administra el jefe. |
| LogicaNegocio.php · `asignarLlaveroDelParque` | Asigna un llavero libre al trabajador activo, con la misma exclusividad que el alta por QR. |
| LogicaNegocio.php · `desactivarTrabajadorDelParque` | Desactiva una cuenta del parque y revoca sus sesiones conservando las mediciones. |
| LogicaNegocio.php · `liberarLlaveroDelParque` | Libera únicamente la asignación que el jefe vio en pantalla. |
| LogicaNegocio.php · `fechaFiltroParque` | Interpreta las fechas del panel en horario peninsular y devuelve sus límites en UTC. |
| LogicaNegocio.php · `historialDelParque` | Devuelve [ calculado a partir del estado y parámetros actuales. |
| LogicaNegocio.php · `historialMediciones` | Historial Mediciones. Con tipo (O3 o TEMPERATURA) la clave fecha+llavero es única y. |
| LogicaNegocio.php · `ultimaMedicion` | Consulta por fecha de captura entre todos los llaveros del parque autorizado. |
| LogicaNegocio.php · `prepararEnlace` | Guarda el hash y encola un correo dentro de la transacción del llamador. |
| LogicaNegocio.php · `registrarTrabajador` | Guarda el hash inicial y exige al trabajador cambiarlo antes de operar. |
| LogicaNegocio.php · `cambiarContrasena` | Cambia la contraseña propia, elimina la obligación inicial y revoca sesiones y enlaces. |
| LogicaNegocio.php · `solicitarRecuperacion` | Encola el correo solo para una cuenta activa sin revelar si existe. |
| LogicaNegocio.php · `registrarSolicitud` | Guarda una solicitud pública sin crear una cuenta ni enviar correos en su nombre. |
| LogicaNegocio.php · `restablecerContrasena` | Actualiza contraseña, consume enlaces y revoca sesiones de forma atómica. |
| LogicaNegocio.php · `textoSoporte` | Texto obligatorio, sin nulos y con longitud acotada. |
| LogicaNegocio.php · `hiloAccesible` | Hilo con permisos: el técnico ve todos; el resto, solo los suyos. |
| LogicaNegocio.php · `hiloPublico` | Formato público de un hilo (fechas ISO, enteros). |
| LogicaNegocio.php · `insertarHilo` | Crea un hilo con su primer mensaje (sin transacción propia). |
| LogicaNegocio.php · `listarHilos` | Técnico: todas las consultas (filtrables por estado). Jefe/organización: las suyas. |
| LogicaNegocio.php · `crearHilo` | Jefe de parque u organización abre una consulta de soporte con su primer mensaje. |
| LogicaNegocio.php · `verHilo` | Hilo con toda la conversación, en orden. |
| LogicaNegocio.php · `responderHilo` | Añade una respuesta. Si responde el técnico, avisa por correo a quien preguntó. |
| LogicaNegocio.php · `cambiarEstadoHilo` | El técnico cierra o reabre una consulta. |
| Recorridos.php · `guardarRecorrido` | Devuelve ['id_ruta'=>$id,'guardada'=>true] calculado a partir del estado y parámetros actuales. |
| Recorridos.php · `fechaRecorrido` | Fecha SQL; rechaza fechas imposibles o futuras. |
| Recorridos.php · `distanciaRecorrido` | Devuelve 6371000*2*asin(sqrt(min(1,$v))) calculado a partir del estado y parámetros actuales. |
| Recorridos.php · `recorridosDelParque` | Devuelve ['rutas'=>$filas,'total'=>$total,'pagina'=>$pagina] calculado a partir del estado y parámetros actuales. |
| Recorridos.php · `verRecorrido` | Devuelve ['ruta'=>$r,'mediciones'=>$lecturas] calculado a partir del estado y parámetros actuales. |
| Recorridos.php · `ambitoRecorridos` | Condición SQL y parámetros de su ámbito, sin confiar en filtros del cliente. |

## Referencias de implementación

- [Código del componente](../src/business_logic/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/business_logic_prompt.md).
