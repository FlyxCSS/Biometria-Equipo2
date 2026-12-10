# Diseño de tests

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

Las suites PHP se organizan por responsabilidad; casos/ conserva escenarios breves y apoyo/ ejecutor, fixtures, SQLite, HTTP y detección de entorno. ejecutar-tests.php lanza procesos separados y propaga fallos. Los ejemplos JSON/HTTP son recursos manuales, no suites ejecutadas automáticamente.

**Sin servidores:** validaciones-test.php; logica-negocio-test.php (SQLite); correo-test.php (plantillas y SMTP de prueba, sin envío real); web-test.php (Node para proxy y mapa). ejecutar-tests.php agrupa validaciones, lógica en memoria y correo. **Con MySQL local:** administración, organización, jefe-parque, paneles y soporte. --http en administración y recorrido-integracion-test.php necesitan también servidor PHP. --integracion --web ejecuta las diez suites del agregador.

**Aislamiento:** conexión localhost, base cuyo nombre termina en _test, mail_transport=file y URL HTTP local. Los fixtures se conservan para inspección; algunas operaciones de borrado eliminan únicamente sus propios datos de prueba. No se ejecutan escenarios contra producción. SENDA_CONFIG y PHPRC explícitos tienen prioridad sobre la detección del entorno preparado.

**Regresiones:** correlativo global y ampliación de cupos sin duplicados; inventario frente a vinculados; aislamiento por parque/organización; vínculo 1:1 y liberación; sesión y revocación; lectura duplicada/conflictiva; GPS/unidad/fecha; recuperación y correo de un uso; consultas privadas; rutas idempotentes; borrado físico de organización y cuentas. Un test de correo local no acredita entrega a un buzón externo.

**Android:** src/test contiene pruebas JVM Debug y Release; src/androidTest pruebas instrumentadas que necesitan un móvil y fixtures autorizados. assembleDebugAndroidTest solo compila el APK. El fixture de contrato HTTP se prepara explícitamente con preparar-android.php y la propiedad indicada por su ayuda; no se presupone que una compilación lo haya ejecutado.

**Resultados:** salida 0 todo correcto, 1 fallo, 2 escenarios omitidos. Un escenario agrupa varias comprobaciones; no sumar como equivalentes las suites y las aserciones. Los comandos completos y requisitos se mantienen en README.md para evitar dos guías divergentes. Evidencias y límites de la revisión actual están en materiales/informes/revision-sprint-3.md.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### administracion-test

Implementación: [src/tests/administracion-test.php](../src/tests/administracion-test.php).

```text
                 -------- administracion-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### DatosMysql

Implementación: [src/tests/apoyo/DatosMysql.php](../src/tests/apoyo/DatosMysql.php).

```text
                 -------- DatosMysql --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### EntornoLocal

Implementación: [src/tests/apoyo/EntornoLocal.php](../src/tests/apoyo/EntornoLocal.php).

```text
                 -------- EntornoLocal --------
                 |
                 |
                 |
                 prepararEntornoLocal() -->
                 |
                 --------------------------------------
```

### Mysql

Implementación: [src/tests/apoyo/Mysql.php](../src/tests/apoyo/Mysql.php).

```text
                 -------- Mysql --------
                 |
                 |
                 |
                 entornoMysql() -->
      Datos <--
                 |
                 |
consulta: Text, parametros: Datos (opcional) --> sql() -->
      Dato <--
                 |
                 |
metodo: Text, ruta: Text, datos: Dato, token: Text, esperado: Z, tipo: Text (opcional) --> pedir() -->
      Datos <--
                 |
                 |
correo: Text --> tokenDelCorreo() -->
      Text <--
                 |
                 |
mensaje: Text --> decodificarCorreo() -->
      Text <--
                 |
                 --------------------------------------
```

### CasoOmitido

Implementación: [src/tests/apoyo/Pruebas.php](../src/tests/apoyo/Pruebas.php).

```text
                 -------- CasoOmitido --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### Pruebas

Implementación: [src/tests/apoyo/Pruebas.php](../src/tests/apoyo/Pruebas.php).

```text
                 -------- Pruebas --------
                 | - correctos: Z
                 | - fallidos: Z
                 | - omitidos: Z
                 | + comprobaciones: Z
                 | + comprobacionesFallidas: Z
                 | - inicio: R
                 |
                 |
                 |
titulo: Text --> __construct() -->
      Pruebas <--
                 |
                 |
nombre: Text, operacion: Dato --> caso() -->
                 |
                 |
                 terminar() -->
      Dato <--
                 |
                 --------------------------------------
```

### Pruebas

Implementación: [src/tests/apoyo/Pruebas.php](../src/tests/apoyo/Pruebas.php).

```text
                 -------- Pruebas --------
                 |
                 |
                 |
condicion: B, descripcion: Text (opcional) --> comprobar() -->
                 |
                 |
condicion: B, descripcion: Text (opcional) --> verificar() -->
                 |
                 |
operacion: Dato, estado: Z --> rechazo() -->
                 |
                 |
operacion: Dato, codigo: Text, campo: Text | Nulo (opcional) --> rechazar() -->
                 |
                 |
codigo: Text, operacion: Dato --> rechaza() -->
                 |
                 |
archivo: Text, contexto: Datos --> ejecutarCaso() -->
                 |
                 |
claves: Datos, contexto: Datos --> requerirDatos() -->
                 |
                 --------------------------------------
```

### ServidorSmtpFalso

Implementación: [src/tests/apoyo/ServidorSmtpFalso.php](../src/tests/apoyo/ServidorSmtpFalso.php).

```text
                 -------- ServidorSmtpFalso --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### BasePrueba

Implementación: [src/tests/apoyo/Sqlite.php](../src/tests/apoyo/Sqlite.php).

```text
                 -------- BasePrueba --------
                 |
                 |
                 |
                 __construct() -->
      BasePrueba <--
                 |
                 |
query: Text, options: Datos (opcional) --> prepare() -->
      Dato <--
                 |
                 --------------------------------------
```

### Validacion

Implementación: [src/tests/apoyo/Validacion.php](../src/tests/apoyo/Validacion.php).

```text
                 -------- Validacion --------
                 |
                 |
                 |
lectura: Datos --> esperarRechazo() -->
                 |
                 --------------------------------------
```

### contrato-rest

Implementación: [src/tests/casos/admin/contrato-rest.php](../src/tests/casos/admin/contrato-rest.php).

```text
                 -------- contrato-rest --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### organizaciones-llaveros

Implementación: [src/tests/casos/admin/organizaciones-llaveros.php](../src/tests/casos/admin/organizaciones-llaveros.php).

```text
                 -------- organizaciones-llaveros --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### plantillas

Implementación: [src/tests/casos/correo/plantillas.php](../src/tests/casos/correo/plantillas.php).

```text
                 -------- plantillas --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### smtp

Implementación: [src/tests/casos/correo/smtp.php](../src/tests/casos/correo/smtp.php).

```text
                 -------- smtp --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### alta-trabajador

Implementación: [src/tests/casos/integracion/alta-trabajador.php](../src/tests/casos/integracion/alta-trabajador.php).

```text
                 -------- alta-trabajador --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### contacto

Implementación: [src/tests/casos/integracion/contacto.php](../src/tests/casos/integracion/contacto.php).

```text
                 -------- contacto --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### limites

Implementación: [src/tests/casos/integracion/limites.php](../src/tests/casos/integracion/limites.php).

```text
                 -------- limites --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### orden-historico

Implementación: [src/tests/casos/integracion/orden-historico.php](../src/tests/casos/integracion/orden-historico.php).

```text
                 -------- orden-historico --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### ozono

Implementación: [src/tests/casos/integracion/ozono.php](../src/tests/casos/integracion/ozono.php).

```text
                 -------- ozono --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### primer-acceso

Implementación: [src/tests/casos/integracion/primer-acceso.php](../src/tests/casos/integracion/primer-acceso.php).

```text
                 -------- primer-acceso --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### recuperacion-tokens

Implementación: [src/tests/casos/integracion/recuperacion-tokens.php](../src/tests/casos/integracion/recuperacion-tokens.php).

```text
                 -------- recuperacion-tokens --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### recuperacion

Implementación: [src/tests/casos/integracion/recuperacion.php](../src/tests/casos/integracion/recuperacion.php).

```text
                 -------- recuperacion --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### recursos

Implementación: [src/tests/casos/integracion/recursos.php](../src/tests/casos/integracion/recursos.php).

```text
                 -------- recursos --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### revocacion

Implementación: [src/tests/casos/integracion/revocacion.php](../src/tests/casos/integracion/revocacion.php).

```text
                 -------- revocacion --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### rutas-privadas

Implementación: [src/tests/casos/integracion/rutas-privadas.php](../src/tests/casos/integracion/rutas-privadas.php).

```text
                 -------- rutas-privadas --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### sesiones

Implementación: [src/tests/casos/integracion/sesiones.php](../src/tests/casos/integracion/sesiones.php).

```text
                 -------- sesiones --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### temperatura

Implementación: [src/tests/casos/integracion/temperatura.php](../src/tests/casos/integracion/temperatura.php).

```text
                 -------- temperatura --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### cuentas

Implementación: [src/tests/casos/jefe/cuentas.php](../src/tests/casos/jefe/cuentas.php).

```text
                 -------- cuentas --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### inventario

Implementación: [src/tests/casos/jefe/inventario.php](../src/tests/casos/jefe/inventario.php).

```text
                 -------- inventario --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### historial

Implementación: [src/tests/casos/logica/historial.php](../src/tests/casos/logica/historial.php).

```text
                 -------- historial --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### mapa

Implementación: [src/tests/casos/logica/mapa.php](../src/tests/casos/logica/mapa.php).

```text
                 -------- mapa --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### perfil-llavero

Implementación: [src/tests/casos/logica/perfil-llavero.php](../src/tests/casos/logica/perfil-llavero.php).

```text
                 -------- perfil-llavero --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### sesion-mediciones

Implementación: [src/tests/casos/logica/sesion-mediciones.php](../src/tests/casos/logica/sesion-mediciones.php).

```text
                 -------- sesion-mediciones --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### cupos

Implementación: [src/tests/casos/organizacion/cupos.php](../src/tests/casos/organizacion/cupos.php).

```text
                 -------- cupos --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### datos

Implementación: [src/tests/casos/organizacion/datos.php](../src/tests/casos/organizacion/datos.php).

```text
                 -------- datos --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### jefes

Implementación: [src/tests/casos/organizacion/jefes.php](../src/tests/casos/organizacion/jefes.php).

```text
                 -------- jefes --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### parques

Implementación: [src/tests/casos/organizacion/parques.php](../src/tests/casos/organizacion/parques.php).

```text
                 -------- parques --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### administracion

Implementación: [src/tests/casos/paneles/administracion.php](../src/tests/casos/paneles/administracion.php).

```text
                 -------- administracion --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### organizacion

Implementación: [src/tests/casos/paneles/organizacion.php](../src/tests/casos/paneles/organizacion.php).

```text
                 -------- organizacion --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### rutas-http

Implementación: [src/tests/casos/paneles/rutas-http.php](../src/tests/casos/paneles/rutas-http.php).

```text
                 -------- rutas-http --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### rutas

Implementación: [src/tests/casos/paneles/rutas.php](../src/tests/casos/paneles/rutas.php).

```text
                 -------- rutas --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### conversacion

Implementación: [src/tests/casos/soporte/conversacion.php](../src/tests/casos/soporte/conversacion.php).

```text
                 -------- conversacion --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### ozono

Implementación: [src/tests/casos/validacion/ozono.php](../src/tests/casos/validacion/ozono.php).

```text
                 -------- ozono --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### temperatura

Implementación: [src/tests/casos/validacion/temperatura.php](../src/tests/casos/validacion/temperatura.php).

```text
                 -------- temperatura --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### logica-fake.test

Implementación: [src/tests/casos/web/logica-fake.test.cjs](../src/tests/casos/web/logica-fake.test.cjs).

```text
                 -------- logica-fake.test --------
                 |
                 |
                 |
responder: Dato --> cliente() -->
      Dato <--
                 | - fetch: operación auxiliar privada
                 | - json: operación auxiliar privada
                 | - json: operación auxiliar privada
                 | - json: operación auxiliar privada
                 | - json: operación auxiliar privada
                 |
                 --------------------------------------
```

### mapa.test

Implementación: [src/tests/casos/web/mapa.test.cjs](../src/tests/casos/web/mapa.test.cjs).

```text
                 -------- mapa.test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### config-pruebas.ejemplo

Implementación: [src/tests/config-pruebas.ejemplo.php](../src/tests/config-pruebas.ejemplo.php).

```text
                 -------- config-pruebas.ejemplo --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### correo-test

Implementación: [src/tests/correo-test.php](../src/tests/correo-test.php).

```text
                 -------- correo-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### ejecutar-tests

Implementación: [src/tests/ejecutar-tests.php](../src/tests/ejecutar-tests.php).

```text
                 -------- ejecutar-tests --------
                 |
                 |
                 |
archivo: Text, opciones: Datos --> ejecutarSuite() -->
                 |
                 --------------------------------------
```

### integracion

Implementación: [src/tests/integracion.php](../src/tests/integracion.php).

```text
                 -------- integracion --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### jefe-parque-test

Implementación: [src/tests/jefe-parque-test.php](../src/tests/jefe-parque-test.php).

```text
                 -------- jefe-parque-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### logica-negocio-test

Implementación: [src/tests/logica-negocio-test.php](../src/tests/logica-negocio-test.php).

```text
                 -------- logica-negocio-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### organizacion-test

Implementación: [src/tests/organizacion-test.php](../src/tests/organizacion-test.php).

```text
                 -------- organizacion-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### paneles-test

Implementación: [src/tests/paneles-test.php](../src/tests/paneles-test.php).

```text
                 -------- paneles-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### preparar-android

Implementación: [src/tests/preparar-android.php](../src/tests/preparar-android.php).

```text
                 -------- preparar-android --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### recorrido-integracion-test

Implementación: [src/tests/recorrido-integracion-test.php](../src/tests/recorrido-integracion-test.php).

```text
                 -------- recorrido-integracion-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### soporte-test

Implementación: [src/tests/soporte-test.php](../src/tests/soporte-test.php).

```text
                 -------- soporte-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### validaciones-test

Implementación: [src/tests/validaciones-test.php](../src/tests/validaciones-test.php).

```text
                 -------- validaciones-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### web-test

Implementación: [src/tests/web-test.php](../src/tests/web-test.php).

```text
                 -------- web-test --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### Recursos y archivos de soporte

- [`src/tests/ejemplos/login.json`](../src/tests/ejemplos/login.json).
- [`src/tests/ejemplos/medicion.json`](../src/tests/ejemplos/medicion.json).
- [`src/tests/endpoints.http`](../src/tests/endpoints.http).

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: PHP y JavaScript; las pruebas Android están en el módulo android.
- Ubicación de implementación: `src/tests/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/tests_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
