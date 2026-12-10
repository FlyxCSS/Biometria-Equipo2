# Diseño de frontend_business_logic

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

`LogicaFake.js` conserva el nombre histórico del proxy y no produce datos ficticios. Su interfaz pública reproduce operaciones de negocio; `#pedir` centraliza URL base, método, Bearer, JSON y traducción de fallos. Las pantallas no abren PDO ni acceden directamente a MySQL.

**Entrada:** token cuando la operación requiere sesión y datos/filtros del contrato. **Salida:** promesa con `data` o error con estado HTTP, código y campos. Respuesta ilegible o fallo de red no se convierte en confirmación. Los identificadores y parámetros se validan/codifican antes de construir URL.

Las operaciones incluyen sesiones, perfil/contraseña, altas y estado de cuentas, organizaciones, parques/cupos, llaveros, trabajadores, historial, estadísticas, recorridos, consultas y asistente. Vincular es una operación de dominio; cambiar el texto de un botón no cambia su endpoint histórico `asignar`.

**Prueba:** src/tests/casos/web/logica-fake.test.cjs comprueba método, token, cuerpo, confirmación y errores. La validación y autorización definitiva siguen en el servidor.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### LogicaFake

Implementación: [src/frontend_business_logic/LogicaFake.js](../src/frontend_business_logic/LogicaFake.js).

```text
                 -------- LogicaFake --------
                 |
                 |
                 |
token: Text, datos: Datos --> cambiarCuentaOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> actualizarOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> eliminarOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> actualizarJefeParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> eliminarJefeParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> guardabosquesOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> guardarRecorrido() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> recorridosDelParque() -->
      Dato <--
                 |
                 |
token: Text, id: Z --> verRecorrido() -->
      Dato <--
                 |
                 |
token: Text --> resumenOrganizacion() -->
      Dato <--
                 |
                 |
token: Text --> organizacionesAdmin() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> registrarOrganizacion() -->
      Dato <--
                 |
                 |
token: Text --> llaverosAdmin() -->
      Dato <--
                 |
                 |
token: Text --> parquesOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> crearParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> actualizarParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> eliminarParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> cambiarCupoOrganizacion() -->
      Dato <--
                 |
                 |
token: Text --> jefesParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> crearJefeParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> desactivarJefeParqueOrganizacion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> registrarLlaveroAdmin() -->
      Dato <--
                 |
                 |
rutaBase = '': Dato (opcional) --> constructor() -->
      LogicaFake <--
                 |
                 |
datos: Datos --> iniciarSesion() -->
      Dato <--
                 |
                 |
token: Text --> consultarSesion() -->
      Dato <--
                 |
                 |
token: Text --> cerrarSesion() -->
      Dato <--
                 |
                 |
token: Text, parque: Dato --> ultimaMedicion() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> registrarTrabajador() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> cambiarContrasena() -->
      Dato <--
                 |
                 |
datos: Datos --> solicitarRecuperacion() -->
      Dato <--
                 |
                 |
datos: Datos --> restablecerContrasena() -->
      Dato <--
                 |
                 |
datos: Datos --> registrarSolicitud() -->
      Dato <--
                 |
                 |
token: Text, estado = '': Dato (opcional) --> listarHilos() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> crearHilo() -->
      Dato <--
                 |
                 |
token: Text, id: Z --> verHilo() -->
      Dato <--
                 |
                 |
token: Text --> llaverosDelParque() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> liberarLlaveroDelParque() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> asignarLlaveroDelParque() -->
      Dato <--
                 |
                 |
token: Text --> trabajadoresDelParque() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> desactivarTrabajadorDelParque() -->
      Dato <--
                 |
                 |
token: Text, filtro: Dato --> historialDelParque() -->
      Dato <--
                 |
                 |
token: Text, id: Z, datos: Datos --> responderHilo() -->
      Dato <--
                 |
                 |
token: Text, id: Z, datos: Datos --> cambiarEstadoHilo() -->
      Dato <--
                 |
                 |
token: Text, datos: Datos --> preguntarAsistente() -->
      Dato <--
                 |
                 |
ruta: Text, metodo: Text, token: Text, datos = null: Dato (opcional), espera = 15000: Dato (opcional) --> #pedir() -->
      Dato <--
                 |
                 --------------------------------------
```

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: JavaScript de navegador.
- Ubicación de implementación: `src/frontend_business_logic/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/frontend_business_logic_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
