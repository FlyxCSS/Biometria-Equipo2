# SENDA · Biometría y Medio Ambiente

## Introducción al proyecto

SENDA es la plataforma del Equipo 2 de Proyecto Biometria 3ro GTI que permite recoger y consultar mediciones ambientales de los trabajadores de un parque. El llavero mide ozono y temperatura, Android añade la ubicación y conserva las lecturas, y el servidor las valida y almacena. OZORA es la presentación pública del proyecto; los paneles SENDA gestionan organizaciones, parques, cuentas, llaveros, consultas y datos ambientales según el rol.

## Sprint actual · Sprint 3

Este sprint se centra en el llavero, las correcciones del Sprint 2, la experiencia de usuario, la gestión web y la seguridad. También hemos adelantado funcionalidades previstas para el Sprint 4; se distinguen a continuación para no atribuirlas al alcance original del Sprint 3.

| Historia del Sprint 3 | Implementación actual |
|---|---|
| HU-01 · Registrar organizaciones | Alta por administrador con contacto, responsable y pack de 10, 25 o 50 llaveros. Correo con enlace para establecer contraseña. |
| HU-02 · Registrar llaveros | Identificadores únicos y control contractual; inventario propio de organización y numeración global S-numérica al completar cupos. |
| Packs y solicitudes de contratación | Packs informativos y formulario público de contacto; la solicitud llega a la bandeja del administrador. No hay cobro, renovación automática ni calendario de suscripciones implementados. |
| HU-03 · Inicio de sesión web | Paneles de administrador, organización y jefe con autorización en servidor. El guardabosques utiliza Android; la web no le ofrece un panel operativo. |
| HU-04 · Crear parques | Alta y edición de parques de la organización autenticada. |
| HU-05 · Distribuir llaveros | Cupos por parque sin superar contrato. Ampliar conserva los dispositivos y crea solo el déficit; se aprovecha inventario libre propio cuando existe. Vinculados cuenta relaciones con trabajadores, no el inventario del parque. |
| HU-07 · Gestionar jefes | Alta por enlace, listado, edición, cambio de parque, desactivación/reactivación y borrado. Consultas privadas persistidas entre usuarios y soporte; avisos por correo. No es una integración con Poliformat. |
| HU-10 · Gestionar llaveros del parque | Consulta, búsqueda, vinculación 1:1, liberación y última actividad del parque autorizado. Vinculado azul, disponible verde e inactivo rojo. |
| HU-11 · Mapa de calor | Web y Android con escala, unidad, filtros y capas de concentración. La web emplea mezcla gaussiana local, con sigma adaptable entre 35 y 140 m y corte a tres sigmas; no implementa una distancia fija de 20–50 m. |

### Correcciones y continuidad del Sprint 2

- **HU-09**, realizada en Sprint 2: el jefe registra trabajadores de su parque. El alta conserva correo de activación con enlace de un uso; no se envía una contraseña en texto plano. Esta decisión sustituye la anotación inicial de enviar la contraseña por correo.
- **HU-14**: acceso real con errores de formato, credenciales, cuenta desactivada, caducidad y límites de intentos.
- **HU-15/HU-16**: QR normalizado, vínculo autorizado y decodificación de O₃, temperatura y batería BLE cuando existen datos válidos.
- **HU-17**: mediciones con GPS de hasta 10 s y error máximo 100 m; el trazado aplica además precisión de hasta 25 m, filtro de oscilación y rechazo de saltos superiores a 10 m/s en intervalos cortos.
- **HU-18/HU-19**: cola local por cuenta, reintentos, inicio/final de ruta y sincronización idempotente de recorridos finalizados. El gráfico del recorrido y los avisos ambientales usan sus lecturas.
- **HU-20**: última telemetría y recepción vigente, sin inventar batería o temperatura ausentes.
- **HU-21**: reglas de complejidad, enlace temporal de un uso y revocación de sesiones. Se valida el formato del correo; no se puede certificar desde un formulario que exista un buzón. La recuperación responde de forma uniforme para evitar revelar cuentas. SMTP confirma aceptación del envío, no lectura ni llegada a la bandeja final.
- **HU-22**: AndroidKeyStore y biometría para desbloquear una credencial; las huellas nunca salen del dispositivo.

### Adelantos del Sprint 4

| Historia prevista | Adelanto incorporado |
|---|---|
| HU-06 · Consultar información ambiental | Datos propios de organización/parque y filtros temporales. |
| HU-08 · Estadísticas por parque y fecha | Media, mínimo, máximo, gráficas y comparación de dos parques de la misma organización. Exportaciones PDF/Excel en web. |
| HU-12 · Historial de mediciones | Historial autenticado y paginado, valor, unidad, tiempo y GPS; consulta y detalle de rutas sincronizadas. |
| HU-13 · Estado y última actividad | Última recepción y medición, umbral configurable de inactividad y búsqueda de llaveros. |

El asistente ambiental es un prototipo de valor añadido. Distingue lecturas de SENDA, contexto modelizado y ayuda local; no convierte la clasificación orientativa de ozono en un índice oficial. La resistencia física de la carcasa, calibración y funcionamiento BLE/GPS/biometría requieren ensayos en dispositivo y montaje real: una compilación correcta no los certifica.

## Flujo de datos y conexiones

```text
Medidor + Bateria → Publicador → EmisoraBLE → anuncios iBeacon
                                                   ↓
Android: BleScanner → IBeaconParser → CapturaLlaveroController + GPS
                                       ↓
                   PreparadorMediciones / PreparadorTemperaturas
                                       ↓
                  RutaService → RouteManager (SQLite y cola)
                                       ↓
            MeasurementSync → LogicaFake.java → ApiClient
                                       ↓ HTTPS
              ServidorRest → LogicaNegocio → MySQL/MariaDB
                                       ↑
 Panel web → LogicaFake.js → GET última O3 / POST operaciones de cuenta
```

1. El trabajador entra con su cuenta. El servidor comprueba que un llavero existe, está disponible en su parque y no pertenece a otra persona antes de vincularlo. Desvincular libera la asignación, conservando lecturas.
2. Durante un recorrido, BLE recibe O3, temperatura y batería. El teléfono exige una posición reciente y precisa para guardar las mediciones; puede actualizarla estando quieto. Igual valor de ozono no significa muestra duplicada.
3. SQLite conserva recorrido y cola por usuario/parque. La sincronización se ejecuta fuera de la interfaz y solo marca enviada una lectura tras `guardada=true`. Una pérdida de red mantiene los datos pendientes.
4. El REST valida la petición y resuelve la identidad. El negocio comprueba rangos, unidad, fecha, permisos, propiedad e identidad de lectura; las transacciones y claves de MySQL protegen los datos.
5. La GUI web invoca su proxy `LogicaFake`, nunca la base de datos. La respuesta vuelve por las mismas capas.

«Fake» es el nombre del proxy remoto; no significa respuestas inventadas. El modo de medidas ficticias del firmware es independiente y se selecciona explícitamente.

## Estructura del repositorio

```text
Biometria-Equipo2/
├── doc/
│   ├── agente_design.md
│   ├── android_design.md
│   ├── business_logic_design.md
│   ├── communication_design.md
│   ├── config_design.md
│   ├── database_design.md
│   ├── frontend_business_logic_design.md
│   ├── microprocesador_design.md
│   ├── tests_design.md
│   ├── tools_design.md
│   ├── web_design.md
│   ├── prompts/                 Un xxx_prompt.md por módulo y uso_prompt.md
│   └── materiales/              Guías, contratos, informes, evidencias y referencias
├── src/
│   ├── agente/                  Prototipo del asistente ambiental con MCP (ver agente/AGENTS.md)
│   ├── android/                 App, recursos y pruebas Java
│   ├── business_logic/          Reglas, validación, persistencia y correo
│   ├── communication/           Adaptadores REST y entrada Plesk
│   ├── config/                  Plantilla; configuración efectiva fuera de Git
│   ├── database/                Esquema y migraciones
│   ├── frontend_business_logic/ Proxy JavaScript del negocio
│   ├── microprocesador/         Sketch único y seis cabeceras, incluida batería
│   ├── tests/                   Suites PHP, escenarios y ejemplos
│   ├── tools/                   Administración y desarrollo local
│   ├── web/
│   │   ├── index.php            Entrada y rutas de la web (solo sirve archivos permitidos)
│   │   ├── .htaccess
│   │   ├── publica/             Web pública de OZORA: portada, presentación y contacto
│   │   ├── acceso/              Acceso común: iniciar sesión, recuperar y cambiar la contraseña inicial
│   │   ├── panel/
│   │   │   ├── admin/           Administrador: organizaciones, cuentas, packs y consultas de soporte
│   │   │   ├── organizacion/    Organización: parques, jefes, guardabosques, estadísticas y consultas
│   │   │   ├── jefe-parque/     Jefe de parque: trabajadores, llaveros y mediciones del parque
│   │   │   └── compartido/      Navegación y sesión, mediciones (tablas y mapa), soporte, asistente y estilos
│   │   ├── assets/              Imágenes, iconos y fuentes
│   │   └── vendor/leaflet/      Biblioteca de mapas
│   └── router.php               Adaptador del servidor PHP local
├── agents/                     Agentes del equipo; no modificado
├── AUTHORS.md
├── README.md
└── .gitignore
```

La primera capa de `doc` contiene solo los diseños y las carpetas `materiales` y `prompts`. El nombre de cada diseño corresponde exactamente a una carpeta de `src`. Se conserva `AUTHORS.md` como archivo de autores solicitado por el equipo, aunque el agente docente mencione `author.md`. Las licencias de fuentes y el wrapper Gradle se conservan por ser necesarios para distribuir y compilar.

## Diseños generales

| Diseño | Responsabilidad y decisiones principales |
|---|---|
| [agente](doc/agente_design.md) | MCP de solo lectura y contratos del prototipo ambiental; integración web/Android a través del backend. |
| [android](doc/android_design.md) | Vistas y permisos, sesión/huella, BLE/GPS, cola, recorridos, mapas y estadísticas. Transporte, almacenamiento y captura separados. |
| [microprocesador](doc/microprocesador_design.md) | Adquisición real o ficticia, tipos/unidades de iBeacon y publicación secuencial. Base original Jordi Bataller i Mascarell. |
| [communication](doc/communication_design.md) | Rutas, contenido, autenticación de entrada y traducción de errores. No decide reglas del parque. |
| [business_logic](doc/business_logic_design.md) | Reglas del dominio, autorización y transacciones sobre el catálogo; errores sin códigos de transporte. |
| [database](doc/database_design.md) | Tablas con TABLE, DESCRIPTION, COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS; roles, usuarios, sensores, medidas y entidades técnicas. |
| [frontend_business_logic](doc/frontend_business_logic_design.md) | Proxy web con el subconjunto de operaciones del negocio. Las firmas lógicas comparten contexto autenticado y datos de dominio. |
| [web](doc/web_design.md) | Portada OZORA, acceso, recuperación, panel y formularios. Consume exclusivamente el proxy. |
| [config](doc/config_design.md) | Plantilla privada y parámetros de entorno, sin secretos versionados. |
| [tools](doc/tools_design.md) | Instalación, migración, correo y utilidades restringidas a CLI/local. |
| [tests](doc/tests_design.md) | Casos de aceptación, límites, errores y aislamiento; distingue pruebas simuladas de integración real. |

Los diseños usan `N`, `Z`, `R`, `B`, `Text`, agregaciones y colecciones. Las flechas distinguen mutación, consulta y operación estática. Los tipos de plataforma se proyectan a adaptadores lógicos. [Inventario de clases y funciones](doc/materiales/informes/revision-funciones.md).

## Despliegue web y backend en Plesk

1. Preparar PHP 8.2 o superior con PDO MySQL, una base MySQL/MariaDB, usuario limitado a esa base y HTTPS. No subir configuraciones privadas a `httpdocs`.
2. Fuera de la raíz pública, crear `senda_s2_privado/` y subir `src/` con sus rutas relativas. Crear `src/config/local.php` a partir de [example.php](src/config/example.php), con credenciales propias, `environment=production`, `app_url=https://TU-DOMINIO/senda`, transporte de correo y remitente autorizados. El proyecto también admite una ruta privada definida mediante `SENDA_CONFIG`.
3. Para una base vacía: `php src/tools/gestionar.php instalar`. Para una instalación existente: comprobar qué migraciones ya tiene y aplicar solo las necesarias; no importar el esquema completo sobre tablas existentes. Temperatura requiere las restricciones de las migraciones 005/006 según el estado anterior. [Guía de temperatura](doc/materiales/guias/temperatura.md).
4. Crear `httpdocs/senda/`. Copiar [plesk-index.php](src/communication/plesk-index.php) como `index.php` y [la regla .htaccess](src/web/.htaccess). El wrapper presupone la carpeta privada anterior; adaptarlo si la disposición del alojamiento cambia.
5. Publicar juntos los adaptadores y el negocio, incluidos `GestionPaneles.php` y `Recorridos.php`. La separación actual de errores requiere `communication/ContextoWeb.php`, `ServidorRest.php`, `business_logic/Apoyo.php`, `LogicaNegocio.php` y `web/index.php` compatibles. No mezclar versiones de esos archivos.
6. Abrir `/senda/` y `/senda/acceso`. Comprobar que `/senda/api/v1/sesiones/actual` rechaza solicitudes sin credencial. Con una cuenta de pruebas autorizada, comprobar acceso, envío y consulta. No publicar `tools/bbdd`, buzones locales ni archivos de entorno.

[Guía local y operaciones del backend](doc/materiales/guias/backend-puesta-en-marcha.md). Estas instrucciones describen el despliegue; la revisión documental no ejecuta migraciones ni publica código automáticamente.

## Despliegue Android

1. Abrir `src/android` en Android Studio, con SDK 36 y JDK compatible con Gradle/AGP (el proyecto se verifica con JBR 21 de Android Studio).
2. Configurar `SENDA_API_BASE=https://TU-DOMINIO/senda/api/v1` mediante propiedades de Gradle del usuario o `-PSENDA_API_BASE=...`. No introducir contraseñas ni tokens en el proyecto.
3. Desde `src/android`, compilar en Windows: `./gradlew.bat :app:assembleDebug`. El APK queda en `app/build/outputs/apk/debug/app-debug.apk`.
4. Conectar el teléfono BLE por USB y seleccionar Run en Android Studio o instalar el APK de desarrollo. No hace falta emulador. Autorizar ubicación precisa, dispositivos cercanos y notificaciones cuando corresponda.
5. Entrar con cuenta real, activar u omitir la huella, vincular el llavero disponible e iniciar un recorrido. El servicio mantiene la captura y ofrece Ver recorrido en la notificación.
6. Para distribución, generar una clave de firma propia fuera de Git y un APK/AAB Release firmado desde Android Studio. `assembleRelease` por sí solo genera actualmente un APK sin firma de distribución.

## Despliegue del sensor

Abrir `src/microprocesador/microprocesador.ino`. Seleccionar SparkFun Pro nRF52840 Mini con el soporte Adafruit nRF52/Bluefruit. Verificar y, cuando el equipo lo decida, cargar por el puerto de la placa.

`USAR_MEDIDA_FAKE=false` conserva la adquisición real existente. Para una prueba explícita puede cambiarse a `true`: Medidor devuelve O3 ficticio de 33 ppb y temperatura ficticia de 23.45 C. La trama actual no marca la simulación; no introducir esas lecturas como observaciones reales del parque. Para ajustar la frecuencia, cambiar el último argumento `3000` de las tres llamadas a `publicarMedida` en `loop`: `1250` por dato aproxima la secuencia a 4 segundos y `10000` a 30 segundos, más la adquisición. No hay temporizador global ni comprobación adicional de intervalo. Batería permanece no disponible sin el divisor externo configurado. No se modifican las constantes de calibración ni el montaje por esta reorganización.

```powershell
arduino-cli compile --fqbn adafruit:nrf52:sparkfunnrf52840mini src/microprocesador
```

## Pruebas y aceptación

Ejecutar los comandos desde la **raíz del proyecto**, en terminales PowerShell de VS Code. Los tests muestran qué escenario pasa o falla, el motivo y el archivo del error.

Las pruebas detectan automáticamente el entorno local que ya tienes preparado en `%LOCALAPPDATA%\SENDA\integracion-local`. **No necesitas crear otra base de datos ni copiar variables en la terminal principal.** Si defines `SENDA_CONFIG` o `PHPRC` manualmente, se respeta tu configuración.

### Tests que no necesitan servidores

```powershell
php src/tests/validaciones-test.php
```

Comprueba formatos, límites, GPS, fechas y valores de ozono y temperatura.

```powershell
php src/tests/logica-negocio-test.php
```

Comprueba directamente la lógica de fotos, vinculación de llaveros, historial y filtros/estadísticas del mapa. Usa una base temporal en memoria.

```powershell
php src/tests/correo-test.php
```

Comprueba las plantillas de bienvenida, recuperación y soporte, los enlaces y el formato del correo. No envía correos reales.

```powershell
php src/tests/web-test.php
```

Comprueba el proxy web `LogicaFake.js` y los cálculos del mapa. El comando es PHP; necesita Node.js instalado para ejecutar las comprobaciones del código JavaScript.

```powershell
php src/tests/ejecutar-tests.php
```

Ejecuta juntos validaciones, lógica en memoria y correo, sin arrancar MySQL ni PHP como servidor.

### Tests con MySQL: arrancar los servidores

**1. Abre otra terminal de PowerShell en VS Code**, dentro de la raíz del proyecto. Copia y pega este bloque completo:

```powershell
$sendaPruebas = "$env:LOCALAPPDATA\SENDA\integracion-local"

$env:PHPRC = "$sendaPruebas\php-test.ini"
$env:SENDA_CONFIG = "$sendaPruebas\config-test.php"

Start-Process `
  -FilePath "$sendaPruebas\tools\mysql-8.4.13-winx64\bin\mysqld.exe" `
  -ArgumentList "--defaults-file=`"$sendaPruebas\mysql-test.ini`"" `
  -WindowStyle Hidden

php -S 127.0.0.1:8081 -t src/web src/router.php
```

Arranca MySQL local y el servidor PHP. **Deja esta terminal abierta** mientras haces las pruebas. Si ya tienes los servidores arrancados, no repitas el bloque. MySQL usa el puerto `3307` y PHP el `8081`.

**2. Vuelve a la terminal principal de VS Code.** Ejecuta el comando del test que quieras comprobar; no necesitas volver a pegar las variables:

```powershell
php src/tests/integracion.php
```

Comprueba el recorrido completo: iniciar sesión, enviar mediciones por HTTP, guardarlas en MySQL y consultarlas. También comprueba permisos, recuperación, caducidad, correo local, contacto y archivos privados. Este comando conserva los escenarios cortos de `recorrido-integracion-test.php`.

```powershell
php src/tests/logica-negocio-test.php --mysql
```

Añade sesiones y guardado/consulta de mediciones a las pruebas de lógica, con MySQL real.

```powershell
php src/tests/administracion-test.php
```

Comprueba organizaciones, responsables, duplicados, límites e inventario del administrador.

```powershell
php src/tests/administracion-test.php --http
```

Añade a la prueba anterior las peticiones reales a la API de administración.

```powershell
php src/tests/organizacion-test.php
```

Comprueba parques, cupos, responsables y separación de datos entre organizaciones.

```powershell
php src/tests/jefe-parque-test.php
```

Comprueba trabajadores, inventario del parque, asignación exclusiva y liberación de llaveros.

```powershell
php src/tests/soporte-test.php
```

Comprueba consultas privadas, respuestas, cierre/reapertura y avisos de correo del soporte.

```powershell
php src/tests/paneles-test.php
```

Comprueba la edición y borrado definitivo de organizaciones y jefes, la separación entre parques y el guardado de recorridos con GPS. Necesita MySQL local; usa datos ficticios.

```powershell
php src/tests/ejecutar-tests.php --integracion --web
```

Ejecuta todas las suites anteriores, incluidas integración y web. Necesita los servidores arrancados y Node.js.

Ejecuta los tests uno detrás de otro. Usan datos ficticios en `senda_test` y un buzón de archivos local; conservan esos datos para inspeccionarlos. Al terminar puedes detener el servidor PHP con `Ctrl+C` en su terminal.

### Cómo leer el resultado

Un **escenario** agrupa varias **comprobaciones**. Por ejemplo, el escenario de correo puede superar 11 comprobaciones:

```text
Comprobaciones: 11 correctas | 0 fallidas | 11 realizadas
Escenarios: 1 correctos | 0 fallidos | 0 omitidos | 0.00 s
```

Las 11 comprobaciones han pasado. `[FALLO]` indica la causa concreta; `[OMITIDO]` indica un escenario que no pudo ejecutarse. Código de salida: `0` si todo pasa, `1` si falla algo y `2` si quedan escenarios omitidos. Un error de ejecución también puede hacer fallar un escenario antes de llegar a una comprobación.

La recuperación responde HTTP 202 con el mismo mensaje para correos válidos, tanto si tienen una cuenta activa como si no. Solo genera un enlace y un correo para una cuenta activa. El detalle de cobertura y el registro de inventario sin parque están en el [diseño de pruebas](doc/tests_design.md).

### Android y aceptación física

**Desde Android Studio, con clic derecho y Run:**

1. Abre Android Studio y selecciona **Open**. Abre la carpeta `src/android` del repositorio y espera a que termine la sincronización de Gradle.
2. En el panel izquierdo selecciona la vista **Project** y abre `app/src/test/java`. Aquí están los tests unitarios que se ejecutan en el ordenador, sin móvil ni emulador.
3. Por ejemplo, busca `com/example/ozora/senda/qr/QrLlaveroParserTest.java`. Haz **clic derecho → Run 'QrLlaveroParserTest'** para comprobar cómo se interpretan los códigos QR.
4. Para ejecutar todos los unitarios, haz **clic derecho → Run Tests** sobre la carpeta `app/src/test/java` o el paquete que quieras comprobar. El nombre exacto de la opción puede incluir el nombre del paquete.
5. Los resultados aparecen en la ventana **Run**, normalmente abajo: a la izquierda están los tests y su estado; en la consola de esa ventana aparecen los mensajes y errores. Haz clic sobre un test fallido para ver su causa. No es la pestaña **Terminal**, salvo que ejecutes los comandos de abajo.

Si usas la vista **Android**, los paquetes aparecen agrupados dentro de `app > java`, identificados con `(test)` y `(androidTest)`.

**Tests que necesitan el móvil:** están en `app/src/androidTest/java`. Por ejemplo, busca `com/example/ozora/senda/AccessScreensTest.java`, conecta tu Xiaomi con la depuración USB activada, acepta la autorización y selecciona el teléfono en Android Studio. Haz **clic derecho → Run 'AccessScreensTest'**. Comprueba que se ha seleccionado el Xiaomi, sin arrancar ningún emulador. Estos tests instalan el APK de pruebas y pueden interactuar con la app; algunos tests de flujos también necesitan el backend de pruebas configurado.

Puedes ejecutar una sola función pulsando el triángulo verde junto a su nombre. Consulta la [guía oficial de ejecución de tests en Android Studio](https://developer.android.com/studio/test/test-in-android-studio).

**Alternativa desde la terminal de VS Code**, empezando en la raíz:

```powershell
cd src/android
```

Entra en la carpeta que contiene `gradlew.bat`. A continuación:

```powershell
./gradlew.bat :app:testDebugUnitTest :app:testReleaseUnitTest
```

Ejecuta los tests JVM de Android sin iniciar un emulador. El caso de contrato HTTP se omite si no se ha preparado una fixture; la salida de Gradle por sí sola no indica que ese caso se haya ejecutado.

Para incluirlo, desde la raíz y con los servidores locales ya arrancados:

```powershell
$env:PHPRC = "$env:LOCALAPPDATA\SENDA\integracion-local\php-test.ini"
$env:SENDA_CONFIG = "$env:LOCALAPPDATA\SENDA\integracion-local\config-test.php"
php src/tests/preparar-android.php
$env:SENDA_CONTRACT_FIXTURE = (Resolve-Path .local/android-contract.json).Path
Push-Location src/android
./gradlew.bat :app:testDebugUnitTest :app:testReleaseUnitTest --rerun-tasks
Pop-Location
```

La fixture contiene únicamente cuentas locales ficticias y queda ignorada por Git. Vuelve a generarla antes de repetir esta prueba: el escenario consume la contraseña inicial y la sustituye. El destino del transporte del contrato es la URL local incluida en la fixture; no requiere cambiar el backend público de la app.

```powershell
./gradlew.bat :app:assembleDebug :app:assembleRelease :app:assembleDebugAndroidTest
```

Compila Debug, Release y el APK instrumentado. Compilar ese APK no equivale a ejecutarlo en un teléfono. BLE, GPS, huella, batería y calibración requieren comprobación física. `src/tests/preparar-android.php` es una herramienta auxiliar para preparar datos de Android.

### Otras comprobaciones disponibles

`node src/agente/skills/probar.js` comprueba el protocolo y las herramientas MCP. Parte de la prueba consulta fuentes externas; sin `SENDA_TOKEN` no valida una cuenta real de SENDA. El firmware se comprueba por separado con Arduino CLI y la placa indicada arriba. No ejecutar pruebas instrumentadas contra cuentas o datos de producción.

## Generación guiada con IA

[Guía de uso SDD](doc/prompts/uso_prompt.md): diseños → plan → tareas → implementación y pruebas. Cada módulo dispone de un prompt con entradas, límites, secuencia y aceptación. Se usan en el mismo chat, releyendo los contratos versionados en cada paso. Las [referencias docentes](doc/materiales/referencias/) y los [diseños del proyecto de referencia](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc) sustentan la notación; los comportamientos de Sprint 0 no sustituyen el sistema actual.

Autores y atribuciones: [AUTHORS.md](AUTHORS.md). El código base del firmware mantiene el reconocimiento a Jordi Bataller i Mascarell. Las cabeceras describen responsabilidad y contribución; el histórico Git conserva la autoría individual de cada cambio.
