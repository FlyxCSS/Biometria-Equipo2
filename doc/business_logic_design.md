# Diseño de business_logic

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

`LogicaNegocio` aplica permisos y reglas sobre la conexión PDO. `Apoyo.php` proporciona validaciones, configuración y ErrorDominio. `GestionPaneles` concentra edición, cuentas e inventario; `Recorridos` sincronización y consulta de rutas. `Correo.php` y `ClienteSmtp.php` gestionan el buzón transaccional. `Asistente.php` solo consulta herramientas autorizadas para responder.

**Roles:** proveedor administra organizaciones y responde consultas; organización gestiona sus parques y jefes; jefe administra trabajadores y llaveros de su parque; trabajador guarda y consulta sus medidas y recorridos. El servidor resuelve identidad y ámbito; nunca acepta de un cliente un rol o parque ajeno como autorización.

**Contrato e inventario:** pack 10/25/50 en la organización; cupos enteros de parques cuya suma no supera contrato. Crear organización no fabrica el pack completo. Completar un cupo conserva inventario del parque, distribuye dispositivos libres propios y genera solo el déficit. La numeración global considera identificadores y BLE S-numéricos, ignora SIM y serializa generación con bloqueo del rol proveedor. El contrato de organización bloquea el reparto. `asignados` en el contrato de parques significa inventario físico; `vinculados` cuenta filas con trabajador. No intercambiar ambos contadores.

**Cuenta y borrado:** activo/inactivo pertenece a USUARIOS; ORGANIZACIONES no tiene estado. Desactivar responsable revoca sus accesos, conservando datos y las cuentas de jefes/trabajadores. Reactivar una cuenta sin contraseña vuelve a encolar alta. Eliminar organización borra físicamente sus cuentas, parques, llaveros, mediciones, rutas y consultas de esas cuentas dentro de una transacción. Borrar un jefe retira físicamente su cuenta y dependencias; no equivale a desactivar. Eliminar un parque con referencias se rechaza.

**Lecturas:** O₃ entero 0..65535 ppb; temperatura -40..50 C con dos decimales; fecha UTC y GPS obligatorio en rango. Identidad `(fecha_hora,id_llavero,tipo)`: el reintento idéntico confirma duplicado y un contenido diferente genera conflicto. Vínculo 1:1, mismo parque y organización. Liberar conserva el histórico.

**Recuperación y correo:** hash de contraseña, token de enlace almacenado como hash, finalidad, caducidad y un uso. La respuesta uniforme a correos de formato válido evita enumerar cuentas; no acredita existencia del buzón. Alta/recuperación/respuesta encolan correo en la transacción y lo entregan fuera de ella. No se envía contraseña en claro. ErrorDominio transporta código, mensaje y campos; communication lo traduce a HTTP.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### ErrorDominio

Implementación: [src/business_logic/Apoyo.php](../src/business_logic/Apoyo.php).

```text
                 -------- ErrorDominio --------
                 | + codigo: Text
                 | + campos: Datos
                 |
                 |
                 |
codigo: Text, mensaje: Text, campos: Datos (opcional) --> __construct() -->
      ErrorDominio <--
                 |
                 --------------------------------------
```

### Apoyo

Implementación: [src/business_logic/Apoyo.php](../src/business_logic/Apoyo.php).

```text
                 -------- Apoyo --------
                 |
                 |
                 |
                 configuracion() -->
      Datos <--
                 |
                 |
config: Datos --> conectar() -->
      Deposito <--
                 |
                 |
datos: Datos, campos: Datos --> exigirCampos() -->
                 |
                 |
valor: Dato --> validarCorreo() -->
      Text <--
                 |
                 |
valor: Dato, correo: Text (opcional) --> validarContrasena() -->
      Text <--
                 |
                 |
correo: Text --> validarCorreoEntregable() -->
      Text <--
                 |
                 |
fecha: Text --> fechaJson() -->
      Text <--
                 |
                 |
datos: Datos --> validarMedicion() -->
      Datos <--
                 |
                 --------------------------------------
```

### Asistente

Implementación: [src/business_logic/Asistente.php](../src/business_logic/Asistente.php).

```text
                 -------- Asistente --------
                 | - MODELO: Dato
                 | - LAT: Dato
                 | - LON: Dato
                 | - PPB_POR_UGM3: Dato
                 | - MAX_VUELTAS: Dato
                 | - fuentes: Datos
                 | - SINONIMOS: Dato
                 | - logica: LogicaNegocio
                 | - config: Datos
                 | - usuario: Datos
                 |
                 |
                 |
logica: LogicaNegocio, config: Datos, usuario: Datos --> __construct() -->
      Asistente <--
                 |
                 |
datos: Datos --> responder() -->
      Datos <--
                 | - conClaude: operación auxiliar privada
                 | - instrucciones: operación auxiliar privada
                 | - herramientas: operación auxiliar privada
                 | - ejecutar: operación auxiliar privada
                 | - estado: operación auxiliar privada estática
                 | - ultimaMedicionParque: operación auxiliar privada
                 | - misMediciones: operación auxiliar privada
                 | - punto: operación auxiliar privada estática
                 | - openMeteo: operación auxiliar privada
                 | - calidadAire: operación auxiliar privada
                 | - ozonoPorHoras: operación auxiliar privada
                 | - tiempo: operación auxiliar privada
                 | - anotarBusquedas: operación auxiliar privada
                 | - demostracion: operación auxiliar privada
                 | - datosPropios: operación auxiliar privada
                 | - mayuscula: operación auxiliar privada estática
                 | - normalizar: operación auxiliar privada estática
                 | - temas: operación auxiliar privada estática
                 | - periodo: operación auxiliar privada estática
                 | - ayuda: operación auxiliar privada estática
                 | - ayudaApp: operación auxiliar privada estática
                 | - preguntasFrecuentes: operación auxiliar privada estática
                 | - fecha: operación auxiliar privada estática
                 |
                 --------------------------------------
```

### ErrorSmtp

Implementación: [src/business_logic/ClienteSmtp.php](../src/business_logic/ClienteSmtp.php).

```text
                 -------- ErrorSmtp --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### ClienteSmtp

Implementación: [src/business_logic/ClienteSmtp.php](../src/business_logic/ClienteSmtp.php).

```text
                 -------- ClienteSmtp --------
                 | - conexion: Dato
                 | - config: Datos
                 |
                 |
                 |
config: Datos --> __construct() -->
      ClienteSmtp <--
                 |
                 |
destinatario: Text, mensaje: Datos --> enviar() -->
                 |
                 |
                 conectado() -->
      B <--
                 |
                 |
                 cerrar() -->
                 |
                 |
                 __destruct() -->
                 | - conectar: operación auxiliar privada
                 | - datos: operación auxiliar privada
                 | - orden: operación auxiliar privada
                 | - respuesta: operación auxiliar privada
                 |
                 --------------------------------------
```

### Correo

Implementación: [src/business_logic/Correo.php](../src/business_logic/Correo.php).

```text
                 -------- Correo --------
                 |
                 |
                 |
db: Deposito, config: Datos --> entregarCorreos() -->
      Z <--
                 |
                 |
correo: Datos, config: Datos --> componerCorreo() -->
      Datos <--
                 |
                 |
asunto: Text, texto: Text, urlApp: Text --> plantillaCorreoHtml() -->
      Text <--
                 |
                 --------------------------------------
```

### GestionPaneles

Implementación: [src/business_logic/GestionPaneles.php](../src/business_logic/GestionPaneles.php).

```text
                 -------- GestionPaneles --------
                 |
                 | - validarPackOrganizacion: operación auxiliar privada
                 | - completarInventario: operación auxiliar privada
                 | - distribuirInventario: operación auxiliar privada
                 |
                 |
usuario: Datos, datos: Datos --> actualizarOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> eliminarOrganizacion() -->
      Datos <--
                 | - borrarCuentaDefinitiva: operación auxiliar privada
                 |
                 |
usuario: Datos, datos: Datos --> cambiarCuentaOrganizacion() -->
      Datos <--
                 | - idPanel: operación auxiliar privada
                 |
                 |
usuario: Datos, datos: Datos --> actualizarJefeParqueOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> eliminarJefeParqueOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos --> guardabosquesOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos --> resumenOrganizacion() -->
      Datos <--
                 |
                 --------------------------------------
```

### LogicaNegocio

Implementación: [src/business_logic/LogicaNegocio.php](../src/business_logic/LogicaNegocio.php).

```text
                 -------- LogicaNegocio --------
                 | - db: Deposito
                 | - config: Datos
                 |
                 | - idOrganizacionDelResponsable: operación auxiliar privada
                 |
                 |
usuario: Datos --> parquesOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> crearParqueOrganizacion() -->
      Datos <--
                 | - parqueDeOrganizacion: operación auxiliar privada
                 | - validarCupo: operación auxiliar privada
                 | - bloquearContrato: operación auxiliar privada
                 | - validarReparto: operación auxiliar privada
                 |
                 |
usuario: Datos, datos: Datos --> cambiarCupoOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos, editarParque: B (opcional) --> actualizarParqueOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> eliminarParqueOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos --> jefesParqueOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> crearJefeParqueOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> desactivarJefeParqueOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos --> organizacionesAdmin() -->
      Datos <--
                 | - textoAdmin: operación auxiliar privada
                 | - correoAdmin: operación auxiliar privada
                 |
                 |
usuario: Datos, datos: Datos --> registrarOrganizacion() -->
      Datos <--
                 |
                 |
usuario: Datos --> llaverosAdmin() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> registrarLlaveroAdmin() -->
      Datos <--
                 | - comprobarDuplicadoLlavero: operación auxiliar privada
                 |
                 |
db: Deposito, config: Datos --> __construct() -->
      LogicaNegocio <--
                 | - consulta: operación auxiliar privada
                 | - usuarioPublico: operación auxiliar privada
                 |
                 |
operacion: Text, ip: Text, correo: Text (opcional) --> limitar() -->
                 |
                 |
datos: Datos --> iniciarSesion() -->
      Datos <--
                 |
                 |
token: Text --> autenticar() -->
      Datos <--
                 |
                 |
usuario: Datos --> consultarSesion() -->
      Datos <--
                 |
                 |
usuario: Datos --> cerrarSesion() -->
      Datos <--
                 | - exigirRol: operación auxiliar privada
                 |
                 |
usuario: Datos, datos: Datos --> actualizarFotoPerfil() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> vincularLlavero() -->
      Datos <--
                 |
                 |
usuario: Datos --> desvincularLlavero() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> guardarMedicion() -->
      Datos <--
                 |
                 |
usuario: Datos --> llaverosDelParque() -->
      Datos <--
                 |
                 |
usuario: Datos --> trabajadoresDelParque() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> asignarLlaveroDelParque() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> desactivarTrabajadorDelParque() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> liberarLlaveroDelParque() -->
      Datos <--
                 | - fechaFiltroParque: operación auxiliar privada
                 |
                 |
usuario: Datos, filtro: Datos --> historialDelParque() -->
      Datos <--
                 |
                 |
usuario: Datos, cursor: Dato (opcional), tipo: Dato (opcional) --> historialMediciones() -->
      Datos <--
                 |
                 |
usuario: Datos, parque: Z --> ultimaMedicion() -->
      Datos <--
                 | - prepararEnlace: operación auxiliar privada
                 |
                 |
usuario: Datos, datos: Datos --> registrarTrabajador() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> cambiarContrasena() -->
      Datos <--
                 |
                 |
datos: Datos --> solicitarRecuperacion() -->
      Datos <--
                 |
                 |
datos: Datos --> registrarSolicitud() -->
      Datos <--
                 |
                 |
datos: Datos --> restablecerContrasena() -->
      Datos <--
                 | - textoSoporte: operación auxiliar privada
                 | - hiloAccesible: operación auxiliar privada
                 | - hiloPublico: operación auxiliar privada
                 | - insertarHilo: operación auxiliar privada
                 |
                 |
usuario: Datos, estado: Text | Nulo (opcional) --> listarHilos() -->
      Datos <--
                 |
                 |
usuario: Datos, datos: Datos --> crearHilo() -->
      Datos <--
                 |
                 |
usuario: Datos, id: Z --> verHilo() -->
      Datos <--
                 |
                 |
usuario: Datos, id: Z, datos: Datos --> responderHilo() -->
      Datos <--
                 |
                 |
usuario: Datos, id: Z, datos: Datos --> cambiarEstadoHilo() -->
      Datos <--
                 |
                 --------------------------------------
```

### Suscripciones

Implementación: [src/business_logic/Suscripciones.php](../src/business_logic/Suscripciones.php) (trait de LogicaNegocio) y [src/business_logic/DocumentoPdf.php](../src/business_logic/DocumentoPdf.php).

```text
usuario: Usuario --> suscripcionOrganizacion() --> Datos   (estado, importe, facturas)
usuario: Usuario, datos: Tarjeta --> pagarSuscripcion() --> Datos   (recibo, factura, periodo)
usuario: Usuario --> suscripcionesAdmin() --> Datos   (organizaciones, métricas, facturas)
usuario: Usuario, id: N, tipo: factura|recibo --> documentoSuscripcion() --> {nombre, pdf}
hoy: Fecha (opcional) --> avisarVencimientos() --> N   (avisos encolados)
```

- Pack 10/25/50 = 1.490/3.250/5.750 € al año sin IVA (21 %). Modalidad anual o mensual (la décima parte del año: el pago anual ahorra dos meses). Se cobra el pack contratado; un periodo por pago.
- Pasarela simulada: solo tarjetas de prueba (4242 4242 4242 4242 y 5555 5555 5555 4444 aprobadas; 4000 0000 0000 0002 rechazada). Se guardan solo los 4 últimos dígitos.
- Renovación: como mucho 60 días antes del vencimiento (7 si se paga por meses); el nuevo año empieza al día siguiente del vencimiento. Si ya caducó, empieza hoy.
- Avisos: `php src/tools/gestionar.php avisar-suscripciones` como tarea diaria; avisa a 30, 7 y 1 días (7 y 1 en la modalidad mensual) sin repetir. En Plesk está programada a diario a las 9:00 con `senda_s2_privado/src/tools/gestionar.php avisar-suscripciones`.

### Recorridos

Implementación: [src/business_logic/Recorridos.php](../src/business_logic/Recorridos.php).

```text
                 -------- Recorridos --------
                 |
                 |
                 |
usuario: Datos, datos: Datos --> guardarRecorrido() -->
      Datos <--
                 | - fechaRecorrido: operación auxiliar privada
                 | - distanciaRecorrido: operación auxiliar privada
                 |
                 |
usuario: Datos, filtros: Datos --> recorridosDelParque() -->
      Datos <--
                 |
                 |
usuario: Datos, id: Z --> verRecorrido() -->
      Datos <--
                 | - ambitoRecorridos: operación auxiliar privada
                 |
                 --------------------------------------
```

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: PHP 8 con PDO/MySQL.
- Ubicación de implementación: `src/business_logic/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/business_logic_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
