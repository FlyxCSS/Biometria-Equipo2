# Diseño de android

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

La aplicación Java separa autenticación (`auth`), transporte (`network`), captura (`bluetooth`, `integration`, `location`), datos (`model`, `routes`), cálculos (`statistics`) y presentación (`ui`). `MainActivity` coordina Inicio, Rutas, Historial, Llavero y Ajustes; `RutaService` mantiene captura en primer plano y notificación. El trabajador utiliza una identidad real de su parque, sin cuentas maestras.

```text
BLE → BleScanner → IBeaconParser → CapturaLlaveroController + LocationTracker
 → PreparadorMediciones / PreparadorTemperaturas → RutaService → RouteManager (SQLite)
 → MeasurementSync / RouteSync → LogicaFake → ApiClient → REST
```

**Captura:** UUID y tipo iBeacon distinguen O₃ entero en ppb, temperatura con signo en centésimas y batería válida. `ControlContadores` y `ControlLecturasSinContador` deduplican por dispositivo en ventanas breves; un valor ambiental repetido no implica por sí mismo duplicado. Cada medición exige GPS de hasta 10 s y precisión de hasta 100 m. El trazado filtra además error superior a 25 m, oscilaciones pequeñas y saltos no plausibles; no fabrica posiciones.

**Persistencia:** SQLite conserva rutas, segmentos, puntos y colas de O₃/temperatura por trabajador/parque. El envío exige `guardada=true` antes de marcar una lectura; el fallo conserva el pendiente. `RouteSync` exporta únicamente recorridos finalizados locales de la sesión, con clave estable por instalación/ruta y máximo de 20000 puntos. No reenvía como reales rutas reconstruidas del servidor ni sensores simulados ajenos al formato de exportación.

**Seguridad y concurrencia:** SessionManager restaura datos cifrados con caducidad; BiometricHelper protege una credencial mediante AndroidKeyStore y BiometricPrompt. No se transmiten huellas. RecoveryViewModel mantiene el estado del flujo durante recreaciones y separa red de interfaz. Los ejecutores, generaciones de petición y comprobación de sesión evitan actualizar otra cuenta o una pantalla destruida.

**Presentación:** HomeMapController y RouteMap usan Leaflet local en WebView y teselas externas con atribución. No se documenta el código interno de Leaflet como clases propias. HistoryScreen pagina datos remotos y descarta respuestas obsoletas; las vistas Canvas representan series y miniaturas. CalidadAire y EnvironmentalAssessment son orientativos, con umbral configurable; ausencia de lectura no es concentración cero.

**Verificación:** pruebas JVM Debug/Release y compilación de APKs; `androidTest` requiere teléfono autorizado y entorno de prueba. Compilar no certifica GPS, cámara, biometría, BLE ni batería reales. No se inicia emulador para esta revisión.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### MainActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/MainActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/MainActivity.java).

```text
                 -------- MainActivity --------
                 | + EXTRA_SHOW_ROUTES: Text
                 | + EXTRA_SECTION: Text
                 | + EXTRA_ROUTE_ID: Text
                 | - PAGE_SIZE: Z
                 | - REQUEST_ROUTE_PERMISSIONS: Z
                 | - REQUEST_SENSOR: Z
                 | - REQUEST_MAP_LOCATION: Z
                 | - REQUEST_ROUTE_NOTIFICATION: Z
                 | - REQUEST_SETTINGS_LOCATION: Z
                 | - notificationPermissionAsked: B
                 | - reloj: Dato
                 | - fecha: Dato
                 | - session: SessionManager
                 | - rutas: RouteManager
                 | - bio: BiometricHelper
                 | - scroll: Dato
                 | - section: Dato
                 | - navigation: Dato
                 | - backToHome: Dato
                 | - tab: Z
                 | - routePage: Z
                 | - historyPage: Z
                 | - routePeriod: RoutePeriod
                 | - routeCards: Datos
                 | - routeRangeStart: Z
                 | - routeRangeEnd: Z
                 | - lastPreviewUpdate: Z
                 | - activo: B
                 | - id: Z
                 | - sensorRuta: Text
                 | - ultimoEnvio: Z
                 | - homeMap: HomeMapController
                 | - history: HistoryScreen
                 | - heatEnabled: B
                 | - heatWeek: B
                 | - mapPermissionAsked: B
                 | - operacionLlavero: B
                 | - cerrando: B
                 | - REMOTO: Dato
                 | - tick: Dato
                 |
                 |
                 |
                 run() -->
                 | # onCreate: operación auxiliar protegida
                 |
                 |
                 handleOnBackPressed() -->
                 | # onNewIntent: operación auxiliar protegida
                 | # onSaveInstanceState: operación auxiliar protegida
                 | # onStart: operación auxiliar protegida
                 | # onStop: operación auxiliar protegida
                 | # onDestroy: operación auxiliar protegida
                 | - mostrar: operación auxiliar privada
                 | - ajustarPanelInicio: operación auxiliar privada
                 | - accion: operación auxiliar privada
                 | - visible: operación auxiliar privada
                 | - textoEn: operación auxiliar privada
                 | # mensaje: operación auxiliar protegida
                 | - actualizar: operación auxiliar privada
                 | - estadoUbicacion: operación auxiliar privada
                 | - permiso: operación auxiliar privada
                 | - estadoSensor: operación auxiliar privada
                 | - mostrarUltima: operación auxiliar privada
                 | - mostrarNivel: operación auxiliar privada
                 | - horaLectura: operación auxiliar privada
                 | - iniciales: operación auxiliar privada estática
                 | - fechaLectura: operación auxiliar privada
                 | - nombreSensor: operación auxiliar privada
                 | - cambiarPagina: operación auxiliar privada
                 | - cargarPagina: operación auxiliar privada
                 | - agregarRuta: operación auxiliar privada
                 | - agregarLectura: operación auxiliar privada
                 | - abrirRuta: operación auxiliar privada
                 | - confirmarSalida: operación auxiliar privada
                 | - acceso: operación auxiliar privada
                 | - ajustes: operación auxiliar privada
                 | - elegido: operación auxiliar privada
                 | - seleccionar: operación auxiliar privada
                 | # onActivityResult: operación auxiliar protegida
                 | - gestionarLlavero: operación auxiliar privada
                 | - cambiarLlavero: operación auxiliar privada
                 | - guardarLlavero: operación auxiliar privada
                 | - actualizarRemoto: operación auxiliar privada
                 | - abrirNotificaciones: operación auxiliar privada
                 | - cambiarUbicacion: operación auxiliar privada
                 | - abrirAjustesApp: operación auxiliar privada
                 | - abrirAsistente: operación auxiliar privada
                 | - mostrarAyuda: operación auxiliar privada
                 | - configurarBiometria: operación auxiliar privada
                 | - configurar: operación auxiliar privada
                 | - ajustarNumero: operación auxiliar privada
                 | - preparar: operación auxiliar privada
                 | - centrarMapa: operación auxiliar privada
                 |
                 |
req: Z, permisos: [Text], resultados: [Z] --> onRequestPermissionsResult() -->
                 | - iniciar: operación auxiliar privada
                 | - confirmarFin: operación auxiliar privada
                 | - finalizar: operación auxiliar privada
                 | - salir: operación auxiliar privada
                 |
                 --------------------------------------
```

### SendaApplication

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/SendaApplication.java](../src/android/app/src/main/java/com/example/ozora/senda/SendaApplication.java).

```text
                 -------- SendaApplication --------
                 |
                 |
                 |
                 onCreate() -->
                 |
                 --------------------------------------
```

### AuthScreen

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/AuthScreen.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/AuthScreen.java).

```text
                 -------- AuthScreen --------
                 | # email: Dato
                 | # password: Dato
                 | - feedback: Dato
                 |
                 | # mostrarFormulario: operación auxiliar protegida
                 | # pagina: operación auxiliar protegida
                 | # mensaje: operación auxiliar protegida
                 | # mostrarEspera: operación auxiliar protegida
                 |
                 --------------------------------------
```

### BiometricHelper

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricHelper.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricHelper.java).

```text
                 -------- BiometricHelper --------
                 | - ALIAS: Text
                 | - activity: Pantalla
                 | - prefs: Dato
                 | - prompt: Dato
                 | - pendiente: Resultado
                 | - tokenPendiente: Text
                 | - datosPendientes: [Z]
                 |
                 |
                 |
activity: Pantalla --> BiometricHelper() -->
      BiometricHelper <--
                 |
                 |
r: BiometricPromptAuthenticationResult --> onAuthenticationSucceeded() -->
                 |
                 |
code: Z, msg: Text --> onAuthenticationError() -->
                 |
                 |
                 activo() -->
      B <--
                 |
                 |
                 disponible() -->
      B <--
                 |
                 |
                 enCurso() -->
      B <--
                 | - almacen: operación auxiliar privada
                 |
                 |
                 borrar() -->
                 |
                 |
                 cancelar() -->
                 |
                 |
token: Text, resultado: Resultado --> activar() -->
                 |
                 |
resultado: Resultado --> abrir() -->
                 | - mostrar: operación auxiliar privada
                 | - completar: operación auxiliar privada
                 | - fallar: operación auxiliar privada
                 |
                 --------------------------------------
```

### BiometricHelper.Resultado

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricHelper.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricHelper.java).

```text
                 -------- BiometricHelper.Resultado --------
                 |
                 |
                 |
token: Text --> aceptar() -->
                 |
                 |
mensaje: Text --> error() -->
                 |
                 --------------------------------------
```

### BiometricSetupActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricSetupActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricSetupActivity.java).

```text
                 -------- BiometricSetupActivity --------
                 | - session: SessionManager
                 | - bio: BiometricHelper
                 | - fromLogin: B
                 |
                 | # onCreate: operación auxiliar protegida
                 |
                 |
                 handleOnBackPressed() -->
                 | # onStart: operación auxiliar protegida
                 | - render: operación auxiliar privada
                 | - activate: operación auxiliar privada
                 |
                 |
token: Text --> aceptar() -->
                 |
                 |
texto: Text --> error() -->
                 | - feedback: operación auxiliar privada
                 | - leave: operación auxiliar privada
                 | # onDestroy: operación auxiliar protegida
                 |
                 --------------------------------------
```

### Login

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/Login.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/Login.java).

```text
                 -------- Login --------
                 | - RED: Dato
                 | - logica: LogicaFake
                 | - bio: BiometricHelper
                 | - ocupado: B
                 | - tokenInicial: Text
                 | - venceInicial: Z
                 |
                 | # onCreate: operación auxiliar protegida
                 | - abrirPanel: operación auxiliar privada
                 | # onDestroy: operación auxiliar protegida
                 | - acceso: operación auxiliar privada
                 |
                 |
token: Text --> aceptar() -->
                 |
                 |
texto: Text --> error() -->
                 | # mensaje: operación auxiliar protegida
                 | - entrar: operación auxiliar privada
                 | - ocultarCorreo: operación auxiliar privada estática
                 | - autenticar: operación auxiliar privada
                 | - agregarClave: operación auxiliar privada
                 | - primerAcceso: operación auxiliar privada
                 |
                 --------------------------------------
```

### RecoveryActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryActivity.java).

```text
                 -------- RecoveryActivity --------
                 | - model: RecoveryViewModel
                 | - email: Dato
                 | - token: Dato
                 | - next: Dato
                 | - repeat: Dato
                 | - step: Step
                 |
                 | # onCreate: operación auxiliar protegida
                 | - render: operación auxiliar privada
                 | - submit: operación auxiliar privada
                 | - clearSecrets: operación auxiliar privada
                 |
                 --------------------------------------
```

### RecoveryToken

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryToken.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryToken.java).

```text
                 -------- RecoveryToken --------
                 |
                 | - RecoveryToken: operación auxiliar privada
                 |
                 |
input: Text --> extract() --x
      Text <--
                 |
                 --------------------------------------
```

### RecoveryViewModel

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java).

```text
                 -------- RecoveryViewModel --------
                 | ~ state: Dato
                 | - network: Dato
                 |
                 |
                 |
application: Dato --> RecoveryViewModel() -->
      RecoveryViewModel <--
                 | ~ observe: operación auxiliar interna
                 | ~ showLink: operación auxiliar interna
                 | ~ showEmail: operación auxiliar interna
                 | ~ request: operación auxiliar interna
                 | ~ reset: operación auxiliar interna
                 | # onCleared: operación auxiliar protegida
                 |
                 --------------------------------------
```

### RecoveryViewModel.Step

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java).

```text
                 -------- RecoveryViewModel.Step --------
                 | ~ EMAIL: Dato
                 | ~ LINK: Dato
                 | ~ DONE: Dato
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### RecoveryViewModel.State

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java).

```text
                 -------- RecoveryViewModel.State --------
                 | ~ step: Step
                 | ~ busy: B
                 | ~ message: Text
                 |
                 | ~ State: operación auxiliar interna
                 |
                 --------------------------------------
```

### ReglasContrasena

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/ReglasContrasena.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/ReglasContrasena.java).

```text
                 -------- ReglasContrasena --------
                 | + AYUDA: Text
                 |
                 | - ReglasContrasena: operación auxiliar privada
                 |
                 |
valor: Text, correo: Text --> problema() --x
      Text <--
                 |
                 --------------------------------------
```

### SessionManager

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/auth/SessionManager.java](../src/android/app/src/main/java/com/example/ozora/senda/auth/SessionManager.java).

```text
                 -------- SessionManager --------
                 | - current: SessionManager
                 | - preferences: Dato
                 | - KEY: Text
                 | + worker: Worker
                 | + expiresAt: Z
                 | + token: Text
                 |
                 | - SessionManager: operación auxiliar privada
                 |
                 |
worker: Worker, expiresAt: Z, token: Text --> open() --x
                 |
                 |
                 current() --x
      SessionManager <--
                 |
                 |
                 clear() --x
                 |
                 |
context: Entorno --> initialize() --x
                 | - cipher: operación auxiliar privada estática
                 | - guardar: operación auxiliar privada estática
                 |
                 |
iso: Text --> instante() --x
      Z <--
                 |
                 --------------------------------------
```

### BleScanner

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleScanner.java](../src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleScanner.java).

```text
                 -------- BleScanner --------
                 | - contexto: Entorno
                 | - oyente: Oyente
                 | - escaner: Dato
                 | - escaneando: B
                 | - nombresPorMac: Datos
                 | - callback: Dato
                 |
                 | ~ onScanResult: operación auxiliar interna
                 | ~ onScanFailed: operación auxiliar interna
                 |
                 |
contexto: Entorno, oyente: Oyente --> BleScanner() -->
      BleScanner <--
                 |
                 |
                 iniciarEscaneo() -->
      B <--
                 |
                 |
                 detenerEscaneo() -->
                 |
                 |
                 estaEscaneando() -->
      B <--
                 | - tienePermisos: operación auxiliar privada
                 |
                 --------------------------------------
```

### BleScanner.Oyente

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleScanner.java](../src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleScanner.java).

```text
                 -------- BleScanner.Oyente --------
                 |
                 |
                 |
medida: Resultado, direccionMac: Text --> alRecibirTrama() -->
                 |
                 |
mensaje: Text --> alOcurrirError() -->
                 |
                 --------------------------------------
```

### BleTestActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleTestActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleTestActivity.java).

```text
                 -------- BleTestActivity --------
                 | - SOLICITUD_PERMISOS: Z
                 | - escaner: BleScanner
                 | - textoEstado: Dato
                 | - textoMedida: Dato
                 | - botonIniciar: Dato
                 | - botonDetener: Dato
                 |
                 | # onCreate: operación auxiliar protegida
                 | - comprobarEIniciar: operación auxiliar privada
                 | - anadirSiFalta: operación auxiliar privada
                 |
                 |
codigo: Z, permisos: [Text], resultados: [Z] --> onRequestPermissionsResult() -->
                 |
                 |
medida: Resultado, direccionMac: Text --> alRecibirTrama() -->
                 |
                 |
mensaje: Text --> alOcurrirError() -->
                 | - mostrarEstado: operación auxiliar privada
                 | - detener: operación auxiliar privada
                 | # onStop: operación auxiliar protegida
                 |
                 --------------------------------------
```

### EstadoLlavero

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/bluetooth/EstadoLlavero.java](../src/android/app/src/main/java/com/example/ozora/senda/bluetooth/EstadoLlavero.java).

```text
                 -------- EstadoLlavero --------
                 | + COMPARTIDO: EstadoLlavero
                 | + VIGENCIA_MS: Z
                 | - sensor: Text
                 | - temperatura: R | Nulo
                 | - bateria: Z
                 | - instanteTemperatura: Z
                 | - instanteBateria: Z
                 |
                 |
                 |
                 reiniciar() -->
                 |
                 |
trama: Resultado, ahora: Z --> actualizar() -->
                 | - vigente: operación auxiliar privada
                 |
                 |
seleccionado: Text, ahora: Z --> temperatura() -->
      R | Nulo <--
                 |
                 |
seleccionado: Text, ahora: Z --> bateria() -->
      Z <--
                 |
                 --------------------------------------
```

### IBeaconParser

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/bluetooth/IBeaconParser.java](../src/android/app/src/main/java/com/example/ozora/senda/bluetooth/IBeaconParser.java).

```text
                 -------- IBeaconParser --------
                 | + COMPANY_ID_APPLE: Z
                 | + TIPO_O3: Z
                 | + TIPO_TEMPERATURA: Z
                 | + TIPO_BATERIA: Z
                 | + NO_DISPONIBLE: Z
                 | + UUID_PROYECTO: Text
                 | - LONGITUD_IBEACON: Z
                 |
                 | - IBeaconParser: operación auxiliar privada
                 |
                 |
datosFabricante: [Z], nombreBle: Text, rssi: Z --> interpretar() --x
      Resultado <--
                 | - leerUint16: operación auxiliar privada estática
                 | - construirUuid: operación auxiliar privada estática
                 |
                 --------------------------------------
```

### IBeaconParser.Resultado

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/bluetooth/IBeaconParser.java](../src/android/app/src/main/java/com/example/ozora/senda/bluetooth/IBeaconParser.java).

```text
                 -------- IBeaconParser.Resultado --------
                 | + uuid: Text
                 | + nombreBle: Text
                 | + major: Z
                 | + minor: Z
                 | + tipo: Z
                 | + contador: Z
                 | + txPower: Z
                 | + rssi: Z
                 |
                 | - Resultado: operación auxiliar privada
                 |
                 |
                 esTemperatura() -->
      B <--
                 |
                 |
                 esBateria() -->
      B <--
                 |
                 |
                 obtenerTemperaturaC() -->
      R | Nulo <--
                 |
                 |
                 obtenerBateriaPorcentaje() -->
      Z <--
                 |
                 |
                 esOzono() -->
      B <--
                 |
                 |
                 obtenerOzonoPpb() -->
      Z <--
                 |
                 |
                 obtenerOzonoPpm() -->
      R | Nulo <--
                 |
                 --------------------------------------
```

### CapturaLlaveroController

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/CapturaLlaveroController.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/CapturaLlaveroController.java).

```text
                 -------- CapturaLlaveroController --------
                 | - ble: BleScanner
                 | - gps: LocationTracker
                 | - oyente: Oyente
                 | - principal: Dato
                 | - preparador: PreparadorMediciones
                 | - llavero: Text
                 | - preparadorTemperaturas: PreparadorTemperaturas
                 | - temperaturaPendiente: Resultado
                 | - instanteTemperaturaPendiente: Z
                 | - ultima: Location
                 | - activo: B
                 | - pendienteUbicacion: Resultado
                 | - instantePendienteMs: Z
                 | - MAX_ESPERA_TRAMA_MS: Z
                 |
                 |
                 |
contexto: Entorno, oyente: Oyente --> CapturaLlaveroController() -->
      CapturaLlaveroController <--
                 |
                 |
texto: Text --> seleccionarQr() -->
      B <--
                 |
                 |
                 getLlaveroSeleccionado() -->
      Text <--
                 |
                 |
                 iniciar() -->
      B <--
                 |
                 |
                 detener() -->
                 |
                 |
trama: Resultado, mac: Text --> alRecibirTrama() -->
                 |
                 |
ubicacion: Location --> alRecibirUbicacion() -->
                 | - publicarTemperatura: operación auxiliar privada
                 | - publicarSiValida: operación auxiliar privada
                 |
                 |
mensaje: Text --> alOcurrirError() -->
                 | - informar: operación auxiliar privada
                 |
                 --------------------------------------
```

### CapturaLlaveroController.Oyente

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/CapturaLlaveroController.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/CapturaLlaveroController.java).

```text
                 -------- CapturaLlaveroController.Oyente --------
                 |
                 |
                 |
                 alRecibirAnuncio() -->
                 |
                 |
medicion: MedicionTemperatura --> alPrepararTemperatura() -->
                 |
                 |
mensaje: Text --> alCambiarEstado() -->
                 |
                 |
ubicacion: Location --> alRecibirUbicacion() -->
                 |
                 |
medicion: MedicionAmbiental, rssi: Z --> alPrepararMedicion() -->
                 |
                 |
motivo: Text --> alDescartarMedicion() -->
                 |
                 --------------------------------------
```

### ControlContadores

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/ControlContadores.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/ControlContadores.java).

```text
                 -------- ControlContadores --------
                 | + VENTANA_MS: Z
                 | - ultimoLlavero: Text
                 | - ultimoContador: Z
                 | - ultimoInstante: Z
                 |
                 |
                 |
llavero: Text, contador: Z, ahoraMs: Z --> aceptar() -->
      B <--
                 |
                 |
                 reiniciar() -->
                 |
                 --------------------------------------
```

### ControlLecturasSinContador

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/ControlLecturasSinContador.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/ControlLecturasSinContador.java).

```text
                 -------- ControlLecturasSinContador --------
                 | - sensor: Text
                 | - instante: Z
                 | - secuencia: Z
                 |
                 |
                 |
seleccionado: Text, ahora: Z --> aceptar() -->
      Z <--
                 |
                 |
                 reiniciar() -->
                 |
                 --------------------------------------
```

### LlaveroFlowTestActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/LlaveroFlowTestActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/LlaveroFlowTestActivity.java).

```text
                 -------- LlaveroFlowTestActivity --------
                 | - SOLICITUD: Z
                 | - estado: Dato
                 | - llavero: Dato
                 | - lectura: Dato
                 | - gps: Dato
                 | - controlador: CapturaLlaveroController
                 |
                 | # onCreate: operación auxiliar protegida
                 | - leerQr: operación auxiliar privada
                 | - solicitarEIniciar: operación auxiliar privada
                 | - siFalta: operación auxiliar privada
                 |
                 |
request: Z, p: [Text], res: [Z] --> onRequestPermissionsResult() -->
                 |
                 |
texto: Text --> alCambiarEstado() -->
                 |
                 |
loc: Location --> alRecibirUbicacion() -->
                 |
                 |
m: MedicionAmbiental, rssi: Z --> alPrepararMedicion() -->
                 |
                 |
motivo: Text --> alDescartarMedicion() -->
                 | - detener: operación auxiliar privada
                 | # onStop: operación auxiliar protegida
                 |
                 --------------------------------------
```

### MedicionSink

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/MedicionSink.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/MedicionSink.java).

```text
                 -------- MedicionSink --------
                 |
                 |
                 |
medicion: MedicionAmbiental --> enviar() -->
                 |
                 --------------------------------------
```

### PreparadorMediciones

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorMediciones.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorMediciones.java).

```text
                 -------- PreparadorMediciones --------
                 | + MAX_EDAD_UBICACION_MS: Z
                 | + MAX_PRECISION_METROS: R
                 | - contadores: ControlContadores
                 | - sinContador: ControlLecturasSinContador
                 |
                 |
                 |
seleccionado: Text, trama: Resultado, ubicacion: Location --> preparar() -->
      Resultado <--
                 | ~ errorUbicacion: operación auxiliar interna estática
                 |
                 |
                 reiniciar() -->
                 |
                 --------------------------------------
```

### PreparadorMediciones.Resultado

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorMediciones.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorMediciones.java).

```text
                 -------- PreparadorMediciones.Resultado --------
                 | + medicion: MedicionAmbiental
                 | + mensaje: Text
                 |
                 | - Resultado: operación auxiliar privada
                 |
                 |
medicion: MedicionAmbiental --> ok() --x
      Resultado <--
                 |
                 |
motivo: Text --> error() --x
      Resultado <--
                 |
                 --------------------------------------
```

### PreparadorTemperaturas

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorTemperaturas.java](../src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorTemperaturas.java).

```text
                 -------- PreparadorTemperaturas --------
                 | - contadores: ControlContadores
                 | - sinContador: ControlLecturasSinContador
                 |
                 |
                 |
sensor: Text, trama: Resultado, ubicacion: Location --> preparar() -->
      MedicionTemperatura <--
                 |
                 |
                 reiniciar() -->
                 |
                 --------------------------------------
```

### LocationTracker

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/location/LocationTracker.java](../src/android/app/src/main/java/com/example/ozora/senda/location/LocationTracker.java).

```text
                 -------- LocationTracker --------
                 | - contexto: Entorno
                 | - gestor: Dato
                 | - oyente: Oyente
                 | - activo: B
                 |
                 |
                 |
contexto: Entorno, oyente: Oyente --> LocationTracker() -->
      LocationTracker <--
                 |
                 |
                 iniciar() -->
      B <--
                 |
                 |
                 detener() -->
                 |
                 |
ubicacion: Location --> onLocationChanged() -->
                 |
                 |
proveedor: Text --> onProviderDisabled() -->
                 |
                 --------------------------------------
```

### LocationTracker.Oyente

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/location/LocationTracker.java](../src/android/app/src/main/java/com/example/ozora/senda/location/LocationTracker.java).

```text
                 -------- LocationTracker.Oyente --------
                 |
                 |
                 |
ubicacion: Location --> alRecibirUbicacion() -->
                 |
                 |
mensaje: Text --> alOcurrirError() -->
                 |
                 --------------------------------------
```

### Measurement

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/model/Measurement.java](../src/android/app/src/main/java/com/example/ozora/senda/model/Measurement.java).

```text
                 -------- Measurement --------
                 | + idLlavero: Text
                 | + tipo: Text
                 | + valorPpb: Z
                 | + latitud: R
                 | + longitud: R
                 | + precisionMetros: R
                 | + fechaIso8601: Text
                 | + contador: Z
                 |
                 |
                 |
idLlavero: Text, valorPpb: Z, latitud: R, longitud: R, precisionMetros: R, fechaIso8601: Text, contador: Z --> Measurement() -->
      Measurement <--
                 |
                 |
                 convertirAPpm() -->
      R <--
                 |
                 |
                 resumen() -->
      Text <--
                 |
                 --------------------------------------
```

### MedicionAmbiental

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/model/MedicionAmbiental.java](../src/android/app/src/main/java/com/example/ozora/senda/model/MedicionAmbiental.java).

```text
                 -------- MedicionAmbiental --------
                 | + idLlavero: Text
                 | + tipo: Text
                 | + valorPpb: Z
                 | + latitud: R
                 | + longitud: R
                 | + precisionMetros: R
                 | + fechaIso8601: Text
                 | + contador: Z
                 |
                 |
                 |
idLlavero: Text, valorPpb: Z, latitud: R, longitud: R, precisionMetros: R, fechaIso8601: Text, contador: Z --> MedicionAmbiental() -->
      MedicionAmbiental <--
                 |
                 |
                 convertirAPpm() -->
      R <--
                 |
                 |
                 resumen() -->
      Text <--
                 |
                 --------------------------------------
```

### MedicionTemperatura

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/model/MedicionTemperatura.java](../src/android/app/src/main/java/com/example/ozora/senda/model/MedicionTemperatura.java).

```text
                 -------- MedicionTemperatura --------
                 | + idLlavero: Text
                 | + centesimas: Z
                 | + fechaIso8601: Text
                 | + latitud: R
                 | + longitud: R
                 |
                 |
                 |
idLlavero: Text, centesimas: Z, fechaIso8601: Text, latitud: R, longitud: R --> MedicionTemperatura() -->
      MedicionTemperatura <--
                 |
                 --------------------------------------
```

### Route

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/model/Route.java](../src/android/app/src/main/java/com/example/ozora/senda/model/Route.java).

```text
                 -------- Route --------
                 | + id: Z
                 | + start: Z
                 | + end: Z | Nulo
                 | + meters: R
                 | + mean: R
                 | + sensor: Text
                 | + count: Z
                 | + minimum: Z
                 | + maximum: Z
                 |
                 |
                 |
id: Z, start: Z, end: Z | Nulo, meters: R, sensor: Text, count: Z, mean: R, minimum: Z, maximum: Z --> Route() -->
      Route <--
                 |
                 --------------------------------------
```

### RoutePoint

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/model/RoutePoint.java](../src/android/app/src/main/java/com/example/ozora/senda/model/RoutePoint.java).

```text
                 -------- RoutePoint --------
                 | + latitude: R
                 | + longitude: R
                 | + segment: Z
                 |
                 |
                 |
latitude: R, longitude: R, segment: Z --> RoutePoint() -->
      RoutePoint <--
                 |
                 --------------------------------------
```

### Worker

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/model/Worker.java](../src/android/app/src/main/java/com/example/ozora/senda/model/Worker.java).

```text
                 -------- Worker --------
                 | + id: Z
                 | + parkId: Z
                 | + name: Text
                 |
                 |
                 |
id: Z, parkId: Z, name: Text --> Worker() -->
      Worker <--
                 |
                 --------------------------------------
```

### ApiClient

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/network/ApiClient.java](../src/android/app/src/main/java/com/example/ozora/senda/network/ApiClient.java).

```text
                 -------- ApiClient --------
                 | ~ base: Text
                 | - depuracion: B
                 |
                 |
                 |
c: Entorno --> ApiClient() -->
      ApiClient <--
                 | ~ ApiClient: operación auxiliar interna
                 |
                 |
metodo: Text, ruta: Text, token: Text, datos: Datos --> pedir() -->
      Datos <--
                 |
                 |
metodo: Text, ruta: Text, token: Text, datos: Datos, espera: Z --> pedir() -->
      Datos <--
                 | - leer: operación auxiliar privada
                 |
                 --------------------------------------
```

### ApiClient.Error

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/network/ApiClient.java](../src/android/app/src/main/java/com/example/ozora/senda/network/ApiClient.java).

```text
                 -------- ApiClient.Error --------
                 | + status: Z
                 |
                 |
                 |
status: Z, msg: Text --> Error() -->
      Error <--
                 |
                 --------------------------------------
```

### LogicaFake

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/network/LogicaFake.java](../src/android/app/src/main/java/com/example/ozora/senda/network/LogicaFake.java).

```text
                 -------- LogicaFake --------
                 | - transporte: ApiClient
                 |
                 |
                 |
contexto: Entorno --> LogicaFake() -->
      LogicaFake <--
                 | ~ LogicaFake: operación auxiliar interna
                 |
                 |
datos: Datos --> iniciarSesion() -->
      Datos <--
                 |
                 |
token: Text, pregunta: Text, historial: Dato --> preguntarAsistente() -->
      Datos <--
                 |
                 |
token: Text --> consultarSesion() -->
      Datos <--
                 |
                 |
token: Text --> cerrarSesion() -->
      Datos <--
                 |
                 |
token: Text, foto: Text --> actualizarFotoPerfil() -->
      Datos <--
                 |
                 |
token: Text, identificador: Text --> vincularLlavero() -->
      Datos <--
                 |
                 |
token: Text --> desvincularLlavero() -->
      Datos <--
                 |
                 |
token: Text, medicion: MedicionAmbiental --> guardarMedicion() -->
      Datos <--
                 |
                 |
token: Text, medicion: MedicionTemperatura --> guardarTemperatura() -->
      Datos <--
                 | - guardarDatos: operación auxiliar privada
                 | ~ datosTemperatura: operación auxiliar interna estática
                 |
                 |
token: Text, datos: Datos --> cambiarContrasena() -->
      Datos <--
                 |
                 |
token: Text, cursor: Text --> historialMediciones() -->
      Datos <--
                 |
                 |
token: Text, cursor: Text, tipo: Text --> historialMediciones() -->
      Datos <--
                 |
                 |
datos: Datos --> solicitarRecuperacion() -->
      Datos <--
                 |
                 |
datos: Datos --> restablecerContrasena() -->
      Datos <--
                 | ~ datosMedicion: operación auxiliar interna estática
                 |
                 |
token: Text, datos: Datos --> guardarRecorrido() -->
      Datos <--
                 |
                 --------------------------------------
```

### MeasurementSync

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/network/MeasurementSync.java](../src/android/app/src/main/java/com/example/ozora/senda/network/MeasurementSync.java).

```text
                 -------- MeasurementSync --------
                 | - RED: Dato
                 | - EN_CURSO: Dato
                 | - REPETIR_RUTAS: Dato
                 | + estado: Text
                 | - owner: SessionManager
                 | - descargada: SessionManager
                 | - PAGINAS_MAXIMAS: Z
                 |
                 | - MeasurementSync: operación auxiliar privada
                 |
                 |
                 enCurso() --x
      B <--
                 |
                 |
session: SessionManager --> estado() --x
      Text <--
                 |
                 |
context: Entorno --> reintentar() --x
      B <--
                 | - comenzar: operación auxiliar privada estática
                 |
                 |
contexto: Entorno --> sincronizar() --x
                 |
                 |
contexto: Entorno --> sincronizarRecorridos() --x
                 | - descargarCuenta: operación auxiliar privada estática
                 | - descargarTipo: operación auxiliar privada estática
                 | - enviarPendientes: operación auxiliar privada estática
                 | - enviarTabla: operación auxiliar privada estática
                 |
                 --------------------------------------
```

### MeasurementSync.Recuento

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/network/MeasurementSync.java](../src/android/app/src/main/java/com/example/ozora/senda/network/MeasurementSync.java).

```text
                 -------- MeasurementSync.Recuento --------
                 | ~ sent: Z
                 | ~ rejected: Z
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### RouteSync

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/network/RouteSync.java](../src/android/app/src/main/java/com/example/ozora/senda/network/RouteSync.java).

```text
                 -------- RouteSync --------
                 |
                 | - RouteSync: operación auxiliar privada
                 | ~ enviar: operación auxiliar interna estática
                 |
                 --------------------------------------
```

### QrLlaveroParser

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/qr/QrLlaveroParser.java](../src/android/app/src/main/java/com/example/ozora/senda/qr/QrLlaveroParser.java).

```text
                 -------- QrLlaveroParser --------
                 | - FORMATO_ID: Dato
                 |
                 | - QrLlaveroParser: operación auxiliar privada
                 |
                 |
textoQr: Text --> extraerIdentificador() --x
      Text <--
                 |
                 --------------------------------------
```

### QrScannerActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/qr/QrScannerActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/qr/QrScannerActivity.java).

```text
                 -------- QrScannerActivity --------
                 | - scan: Dato
                 | - session: SessionManager
                 | - manualVisible: B
                 |
                 | # onStart: operación auxiliar protegida
                 | # onCreate: operación auxiliar protegida
                 |
                 |
s: Dato, start: Z, count: Z, after: Z --> beforeTextChanged() -->
                 |
                 |
s: Dato, start: Z, before: Z, count: Z --> onTextChanged() -->
                 |
                 |
value: Dato --> afterTextChanged() -->
                 | # onSaveInstanceState: operación auxiliar protegida
                 | - manual: operación auxiliar privada
                 | - showManual: operación auxiliar privada
                 | - selectManual: operación auxiliar privada
                 | - scan: operación auxiliar privada
                 | - message: operación auxiliar privada
                 | - result: operación auxiliar privada
                 |
                 --------------------------------------
```

### QrTestActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/qr/QrTestActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/qr/QrTestActivity.java).

```text
                 -------- QrTestActivity --------
                 | - textoResultado: Dato
                 | - botonEscanear: Dato
                 |
                 | # onCreate: operación auxiliar protegida
                 | - iniciarLecturaQr: operación auxiliar privada
                 | - mostrarIdentificador: operación auxiliar privada
                 |
                 --------------------------------------
```

### RouteActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/routes/RouteActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/routes/RouteActivity.java).

```text
                 -------- RouteActivity --------
                 | - clock: Dato
                 | - tick: Dato
                 | - session: SessionManager
                 | - manager: RouteManager
                 | - map: RouteMap
                 | - id: Z
                 | - silenceSeconds: Z
                 | - header: Dato
                 | - controls: Dato
                 | - signal: Dato
                 | - duration: Dato
                 | - count: Dato
                 | - lastOzone: Dato
                 | - recording: Dato
                 | - calidadAvisada: CalidadAire
                 | - conteoAvisado: Z
                 |
                 |
                 |
                 run() -->
                 | - vibrarAviso: operación auxiliar privada
                 | # onCreate: operación auxiliar protegida
                 | - buildScreen: operación auxiliar privada
                 | - metric: operación auxiliar privada
                 | - refresh: operación auxiliar privada
                 | - confirmFinish: operación auxiliar privada
                 | - showSummary: operación auxiliar privada
                 | # onStart: operación auxiliar protegida
                 | # onStop: operación auxiliar protegida
                 | # onDestroy: operación auxiliar protegida
                 |
                 --------------------------------------
```

### RouteManager

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/routes/RouteManager.java](../src/android/app/src/main/java/com/example/ozora/senda/routes/RouteManager.java).

```text
                 -------- RouteManager --------
                 | - PAUSA_RECORRIDO: Z
                 | - CON_LECTURAS: Text
                 | - NUMERO: Text
                 |
                 |
                 |
context: Entorno --> RouteManager() -->
      RouteManager <--
                 |
                 |
context: Entorno, archivo: Text --> RouteManager() -->
      RouteManager <--
                 |
                 |
db: DepositoLocal --> onCreate() -->
                 |
                 |
db: DepositoLocal, oldVersion: Z, newVersion: Z --> onUpgrade() -->
                 |
                 |
worker: Worker, ozono: [LecturaServidor], temperaturas: [LecturaServidor] --> importarDelServidor() -->
      Z <--
                 | - crearTemperaturas: operación auxiliar privada
                 |
                 |
ruta: Z, m: MedicionTemperatura --> temperatura() -->
                 |
                 |
worker: Worker, ruta: Z, limite: Z, offset: Z --> temperaturasRuta() -->
      Filas <--
                 |
                 |
usuario: Z, parque: Z, sensor: Text --> iniciar() -->
      Z <--
                 |
                 |
id: Z --> finalizar() -->
                 | ~ util: operación auxiliar interna estática
                 |
                 |
id: Z, p: Location, segmento: Z, distancia: R --> punto() -->
                 |
                 |
id: Z, m: MedicionAmbiental --> lectura() -->
                 |
                 |
usuario: Z, parque: Z --> resumen() -->
      Filas <--
                 |
                 |
ruta: Z --> ultima() -->
      Filas <--
                 |
                 |
trabajador: Worker --> estadoEnvios() -->
      Text <--
                 |
                 |
trabajador: Worker --> reintentarEnvios() -->
                 |
                 |
ruta: Z --> puntos() -->
      [RoutePoint] <--
                 |
                 |
worker: Worker, limite: Z, desplazamiento: Z --> listar() -->
      Filas <--
                 |
                 |
worker: Worker, since: Text, until: Text --> puntosCalor() -->
      Filas <--
                 |
                 |
worker: Worker, since: Z, until: Z, limit: Z, offset: Z --> listarPeriodo() -->
      Filas <--
                 |
                 |
worker: Worker, id: Z --> numeroRuta() -->
      Z <--
                 |
                 |
worker: Worker, routeId: Z --> vistaPrevia() -->
      [RoutePoint] <--
                 |
                 |
worker: Worker --> ultimaConEnvio() -->
      Filas <--
                 |
                 |
worker: Worker, sensor: Text, limite: Z, desplazamiento: Z --> historial() -->
      Filas <--
                 |
                 |
worker: Worker, id: Z, limite: Z, desplazamiento: Z --> lecturasRuta() -->
      Filas <--
                 |
                 |
worker: Worker, id: Z --> ruta() -->
      Route <--
                 |
                 |
worker: Worker --> ultimaRuta() -->
      Route <--
                 | - leerRuta: operación auxiliar privada
                 |
                 --------------------------------------
```

### RouteManager.LecturaServidor

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/routes/RouteManager.java](../src/android/app/src/main/java/com/example/ozora/senda/routes/RouteManager.java).

```text
                 -------- RouteManager.LecturaServidor --------
                 | + fecha: Text
                 | + nombreMicro: Text
                 | + valor: R
                 | + lat: R
                 | + lon: R
                 | + instante: Z
                 |
                 |
                 |
fecha: Text, nombreMicro: Text, valor: R, lat: R, lon: R --> LecturaServidor() -->
      LecturaServidor <--
                 | - milisegundos: operación auxiliar privada estática
                 |
                 --------------------------------------
```

### RoutePeriod

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/routes/RoutePeriod.java](../src/android/app/src/main/java/com/example/ozora/senda/routes/RoutePeriod.java).

```text
                 -------- RoutePeriod --------
                 | ~ TODAY: Dato
                 | ~ YESTERDAY: Dato
                 | ~ THIS_WEEK: Dato
                 | ~ LAST_SEVEN_DAYS: Dato
                 |
                 |
                 |
now: Z, zone: Dato --> bounds() -->
      [Z] <--
                 |
                 --------------------------------------
```

### RutaService

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/routes/RutaService.java](../src/android/app/src/main/java/com/example/ozora/senda/routes/RutaService.java).

```text
                 -------- RutaService --------
                 | + actual: Z
                 | + ultimoAnuncio: Z
                 | + desde: Z
                 | + estado: Text
                 | - previa: Location
                 | - segmento: Z
                 | - vence: Z
                 | - rutas: RouteManager
                 | - gps: LocationTracker
                 | - captura: CapturaLlaveroController
                 | - handler: Dato
                 | - PRECISION_TRAZADO_M: R
                 | - VELOCIDAD_MAXIMA_MS: R
                 | - ultimoGps: Z
                 |
                 |
                 |
i: Dato --> onBind() -->
      Dato <--
                 |
                 |
i: Dato, flags: Z, startId: Z --> onStartCommand() -->
      Z <--
                 |
                 |
context: Entorno, routes: RouteManager, id: Z --> finalizar() --x
                 | - caducada: operación auxiliar privada
                 |
                 |
s: Text --> alCambiarEstado() -->
                 |
                 |
s: Text --> alOcurrirError() -->
                 |
                 |
s: Text --> alDescartarMedicion() -->
                 |
                 |
                 alRecibirAnuncio() -->
                 |
                 |
p: Location --> alRecibirUbicacion() -->
                 |
                 |
m: MedicionAmbiental, rssi: Z --> alPrepararMedicion() -->
                 |
                 |
medicion: MedicionTemperatura --> alPrepararTemperatura() -->
                 | - detenerSensores: operación auxiliar privada
                 |
                 |
                 onDestroy() -->
                 |
                 --------------------------------------
```

### EnvironmentalAssessment

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/statistics/EnvironmentalAssessment.java](../src/android/app/src/main/java/com/example/ozora/senda/statistics/EnvironmentalAssessment.java).

```text
                 -------- EnvironmentalAssessment --------
                 |
                 |
                 |
ppb: Z, threshold: Z --> aviso() --x
      Text <--
                 |
                 --------------------------------------
```

### StatisticsCalculator

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/statistics/StatisticsCalculator.java](../src/android/app/src/main/java/com/example/ozora/senda/statistics/StatisticsCalculator.java).

```text
                 -------- StatisticsCalculator --------
                 |
                 |
                 |
route: Route, now: Z --> resumen() --x
      Text <--
                 |
                 --------------------------------------
```

### AccountActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/AccountActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/AccountActivity.java).

```text
                 -------- AccountActivity --------
                 | - session: SessionManager
                 | - prefs: Dato
                 | - photo: Text
                 | - busy: B
                 | - picker: Dato
                 | - cameraUri: Dato
                 | - camera: Dato
                 |
                 | - abrirCamara: operación auxiliar privada
                 | - elegirFoto: operación auxiliar privada
                 | - rotacion: operación auxiliar privada
                 | - procesarFoto: operación auxiliar privada
                 | - subirFoto: operación auxiliar privada
                 | - editarConLapiz: operación auxiliar privada
                 |
                 |
context: Dato, session: SessionManager --> preferences() --x
      Dato <--
                 | # onCreate: operación auxiliar protegida
                 | # onStart: operación auxiliar protegida
                 | # onSaveInstanceState: operación auxiliar protegida
                 | - showPhoto: operación auxiliar privada
                 |
                 |
view: Dato, foto: Text --> mostrarFoto() --x
                 | - save: operación auxiliar privada
                 | - security: operación auxiliar privada
                 | - changePassword: operación auxiliar privada
                 |
                 --------------------------------------
```

### AsistenteActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/AsistenteActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/AsistenteActivity.java).

```text
                 -------- AsistenteActivity --------
                 | - SUGERENCIAS: [Text]
                 | - FORMATO: Dato
                 | - hilo: Dato
                 | - historial: [Dato]
                 | - session: SessionManager
                 | - mensajes: Dato
                 | - desplazamiento: Dato
                 | - sugerencias: Dato
                 | - pregunta: Dato
                 | - enviar: Dato
                 | - ocupado: B
                 |
                 | # onCreate: operación auxiliar protegida
                 | - enviarPregunta: operación auxiliar privada
                 | - ultimos: operación auxiliar privada estática
                 | - burbuja: operación auxiliar privada
                 | - burbujaError: operación auxiliar privada
                 | - conFormato: operación auxiliar privada
                 | - etiqueta: operación auxiliar privada
                 | - fondo: operación auxiliar privada
                 | - volverAlAcceso: operación auxiliar privada
                 | # onDestroy: operación auxiliar protegida
                 |
                 --------------------------------------
```

### BarChartView

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/BarChartView.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/BarChartView.java).

```text
                 -------- BarChartView --------
                 | - bar: Dato
                 | - grid: Dato
                 | - text: Dato
                 | - values: [R]
                 | - labels: [Text]
                 | - highlightLast: B
                 | - empty: Text
                 |
                 |
                 |
context: Entorno, attrs: Dato --> BarChartView() -->
      BarChartView <--
                 |
                 |
values: [R], labels: [Text], highlightLast: B, emptyMessage: Text --> setData() -->
                 | # onDraw: operación auxiliar protegida
                 |
                 --------------------------------------
```

### CalidadAire

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/CalidadAire.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/CalidadAire.java).

```text
                 -------- CalidadAire --------
                 | ~ BUENA: Dato
                 | ~ MODERADA: Dato
                 | ~ MALA: Dato
                 | + etiqueta: Text
                 | + corta: Text
                 | + texto: Z
                 | + fondo: Z
                 | + punto: Z
                 |
                 | ~ CalidadAire: operación auxiliar interna
                 |
                 |
ppb: R, umbral: Z --> de() --x
      CalidadAire <--
                 |
                 |
context: Entorno, session: SessionManager --> umbral() --x
      Z <--
                 |
                 |
                 consejo() -->
      Text <--
                 |
                 --------------------------------------
```

### FieldScreen

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/FieldScreen.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/FieldScreen.java).

```text
                 -------- FieldScreen --------
                 | - BOSQUE: Z
                 | - TEXTO: Z
                 | # contenido: Dato
                 | - error: Dato
                 | - aviso: Dato
                 |
                 | # aviso: operación auxiliar protegida
                 | # cerrarAviso: operación auxiliar protegida
                 | # onStop: operación auxiliar protegida
                 |
                 |
context: Dato, bold: B --> inter() --x
      Dato <--
                 |
                 |
campo: Dato --> ojoContrasena() --x
                 | # dp: operación auxiliar protegida
                 | # protegerBarras: operación auxiliar protegida
                 | # pagina: operación auxiliar protegida
                 | # texto: operación auxiliar protegida
                 | # tarjeta: operación auxiliar protegida
                 | # boton: operación auxiliar protegida
                 | # campo: operación auxiliar protegida
                 | # mensajes: operación auxiliar protegida
                 | # mensaje: operación auxiliar protegida
                 |
                 --------------------------------------
```

### HistoryScreen

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/HistoryScreen.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/HistoryScreen.java).

```text
                 -------- HistoryScreen --------
                 | - IO: Dato
                 | - activity: Pantalla
                 | - root: Dato
                 | - session: SessionManager
                 | - cursors: [Text]
                 | - page: Z
                 | - generation: Z
                 | - chartGeneration: Z
                 | - period: Z
                 | - closed: B
                 | - busy: B
                 | - temperature: B
                 | - next: Text
                 | - PAGINAS_GRAFICO: Z
                 |
                 |
                 |
activity: Pantalla, root: Dato, session: SessionManager --> HistoryScreen() -->
      HistoryScreen <--
                 |
                 |
                 close() -->
                 | - chart: operación auxiliar privada
                 | - muestras: operación auxiliar privada
                 | - reset: operación auxiliar privada
                 | - text: operación auxiliar privada
                 | - valid: operación auxiliar privada
                 | - load: operación auxiliar privada
                 | - finishLoading: operación auxiliar privada
                 | - dp: operación auxiliar privada
                 | - card: operación auxiliar privada
                 | - label: operación auxiliar privada
                 |
                 --------------------------------------
```

### HistoryScreen.Reading

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/HistoryScreen.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/HistoryScreen.java).

```text
                 -------- HistoryScreen.Reading --------
                 | ~ valor: Text
                 | ~ date: Text
                 | ~ sensor: Text
                 | ~ status: Text
                 | ~ error: Text
                 |
                 | ~ Reading: operación auxiliar interna
                 |
                 --------------------------------------
```

### HomeMapController

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/HomeMapController.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/HomeMapController.java).

```text
                 -------- HomeMapController --------
                 | - activity: Pantalla
                 | - root: Dato
                 | - web: Dato
                 | - location: LocationTracker
                 | - session: SessionManager
                 | - reader: Dato
                 | - ready: B
                 | - disposed: B
                 | - enabled: B
                 | - week: B
                 | - foreground: B
                 | - mapUnavailable: B
                 | - last: Location
                 | - points: [Dato]
                 | - min: Z
                 | - max: Z
                 | - lastRefresh: Z
                 | - temperature: B
                 |
                 |
                 |
activity: Pantalla, root: Dato, session: SessionManager, enabled: B, week: B --> HomeMapController() -->
      HomeMapController <--
                 |
                 |
activity: Pantalla, root: Dato, session: SessionManager, enabled: B, week: B, backdrop: B --> HomeMapController() -->
      HomeMapController <--
                 |
                 |
view: Dato, url: Text --> onPageFinished() -->
                 |
                 |
view: Dato, request: Dato, error: Dato --> onReceivedError() -->
                 |
                 |
view: Dato, request: Dato --> shouldOverrideUrlLoading() -->
      B <--
                 | - updateMapInset: operación auxiliar privada
                 | ~ mapHtml: operación auxiliar interna estática
                 | - asset: operación auxiliar privada estática
                 |
                 |
                 heatEnabled() -->
      B <--
                 |
                 |
                 weekSelected() -->
      B <--
                 |
                 |
                 start() -->
                 |
                 |
                 stop() -->
                 |
                 |
                 destroy() -->
                 |
                 |
                 recenter() -->
                 |
                 |
position: Location --> alRecibirUbicacion() -->
                 |
                 |
error: Text --> alOcurrirError() -->
                 | - position: operación auxiliar privada
                 | - updateControls: operación auxiliar privada
                 |
                 |
force: B --> refresh() -->
                 | - render: operación auxiliar privada
                 | - showStatus: operación auxiliar privada
                 | - status: operación auxiliar privada
                 |
                 --------------------------------------
```

### KeyringScreen

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/KeyringScreen.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/KeyringScreen.java).

```text
                 -------- KeyringScreen --------
                 | - root: Dato
                 | - context: Entorno
                 |
                 |
                 |
root: Dato --> KeyringScreen() -->
      KeyringScreen <--
                 | - text: operación auxiliar privada
                 | - color: operación auxiliar privada
                 |
                 |
session: SessionManager, routes: RouteManager, prefs: Dato, sensor: Text, active: B, receiving: B, state: Text --> refresh() -->
                 | - cuando: operación auxiliar privada estática
                 |
                 --------------------------------------
```

### KeyringStatus

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/KeyringStatus.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/KeyringStatus.java).

```text
                 -------- KeyringStatus --------
                 |
                 | - KeyringStatus: operación auxiliar privada
                 |
                 |
active: B, route: Z, captureRoute: Z, lastAdvertisement: Z, now: Z, timeoutSeconds: Z --> receiving() --x
      B <--
                 |
                 --------------------------------------
```

### LineChartView

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/LineChartView.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/LineChartView.java).

```text
                 -------- LineChartView --------
                 | - linea: Dato
                 | - area: Dato
                 | - rejilla: Dato
                 | - texto: Dato
                 | - punto: Dato
                 | - umbralPaint: Dato
                 | - valores: [Dato]
                 | - inicio: Text
                 | - fin: Text
                 | - unidad: Text
                 | - vacio: Text
                 | - umbral: R
                 | - decimales: B
                 |
                 |
                 |
context: Entorno, attrs: Dato --> LineChartView() -->
      LineChartView <--
                 |
                 |
datos: [Dato], horaInicio: Text, horaFin: Text, unidadDatos: Text, umbralOzono: R, conDecimales: B, mensajeVacio: Text --> setDatos() -->
                 | - formato: operación auxiliar privada
                 | # onDraw: operación auxiliar protegida
                 |
                 --------------------------------------
```

### PermissionsActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/PermissionsActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/PermissionsActivity.java).

```text
                 -------- PermissionsActivity --------
                 | - notifications: B
                 | - session: SessionManager
                 |
                 | # onCreate: operación auxiliar protegida
                 | # onResume: operación auxiliar protegida
                 | - granted: operación auxiliar privada
                 | - gps: operación auxiliar privada
                 | - text: operación auxiliar privada
                 | - refresh: operación auxiliar privada
                 | - enable: operación auxiliar privada
                 | - system: operación auxiliar privada
                 | - open: operación auxiliar privada
                 |
                 |
code: Z, permissions: [Text], results: [Z] --> onRequestPermissionsResult() -->
                 |
                 --------------------------------------
```

### RouteCardView

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/RouteCardView.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/RouteCardView.java).

```text
                 -------- RouteCardView --------
                 | - routeId: Z
                 | - start: Z
                 | - numero: Z
                 | - calidad: CalidadAire
                 | - active: B
                 |
                 |
                 |
context: Entorno --> RouteCardView() -->
      RouteCardView <--
                 |
                 |
calidad: CalidadAire --> setCalidad() -->
                 | - pintarEstado: operación auxiliar privada
                 |
                 |
id: Z, numero: Z, start: Z, end: Z | Nulo, meters: R, count: Z, points: [RoutePoint] --> bind() -->
                 |
                 |
points: [RoutePoint] --> setPoints() -->
                 |
                 |
route: Route, now: Z --> update() -->
                 | - update: operación auxiliar privada
                 |
                 --------------------------------------
```

### RouteMap

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/RouteMap.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/RouteMap.java).

```text
                 -------- RouteMap --------
                 | - web: Dato
                 | - status: Dato
                 | - ready: B
                 | - disposed: B
                 | - hasPoints: B
                 | - offline: B
                 | - draw: Text
                 | - active: B
                 |
                 |
                 |
activity: Pantalla, web: Dato, status: Dato, active: B --> RouteMap() -->
      RouteMap <--
                 |
                 |
view: Dato, url: Text --> onPageFinished() -->
                 |
                 |
view: Dato, request: Dato --> shouldOverrideUrlLoading() -->
      B <--
                 |
                 |
points: [RoutePoint], readings: [Dato], top: Z, bottom: Z --> update() -->
                 | - render: operación auxiliar privada
                 |
                 |
                 checkTiles() -->
                 | - showStatus: operación auxiliar privada
                 |
                 |
                 destroy() -->
                 |
                 --------------------------------------
```

### RoutePreviewView

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/RoutePreviewView.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/RoutePreviewView.java).

```text
                 -------- RoutePreviewView --------
                 | - paint: Dato
                 | - points: [[R]]
                 | - bitmapPaint: Dato
                 | - texture: Dato
                 | - seed: Z
                 |
                 |
                 |
context: Entorno, attrs: Dato --> RoutePreviewView() -->
      RoutePreviewView <--
                 |
                 |
value: Z --> setSeed() -->
                 |
                 |
route: [RoutePoint] --> setPoints() -->
                 | # onDraw: operación auxiliar protegida
                 |
                 --------------------------------------
```

### RouteScreen

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/RouteScreen.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/RouteScreen.java).

```text
                 -------- RouteScreen --------
                 | # INK: Z
                 | # MUTED: Z
                 | # GREEN: Z
                 | # SAGE: Z
                 | # CREAM: Z
                 |
                 | # column: operación auxiliar protegida
                 | # label: operación auxiliar protegida
                 | # backButton: operación auxiliar protegida
                 | # card: operación auxiliar protegida
                 | # valueWithUnit: operación auxiliar protegida
                 | # chip: operación auxiliar protegida
                 | # addWithTopMargin: operación auxiliar protegida
                 |
                 --------------------------------------
```

### SummaryActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/SummaryActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/SummaryActivity.java).

```text
                 -------- SummaryActivity --------
                 | - PREVIEW: Z
                 | - PAGE: Z
                 | - time: Dato
                 | - session: SessionManager
                 | - manager: RouteManager
                 | - route: Route
                 | - map: RouteMap
                 | - rows: Dato
                 | - chart: LineChartView
                 | - all: Dato
                 | - more: Dato
                 | - average: Dato
                 | - maximum: Dato
                 | - minimum: Dato
                 | - temperature: B
                 | - expanded: B
                 | - shown: Z
                 | - temperatureCount: Z
                 |
                 | # onCreate: operación auxiliar protegida
                 | - buildScreen: operación auxiliar privada
                 | - filter: operación auxiliar privada
                 | - textButton: operación auxiliar privada
                 | - stat: operación auxiliar privada
                 | - readings: operación auxiliar privada
                 | - refreshChart: operación auxiliar privada
                 | - refreshReadings: operación auxiliar privada
                 | - appendRows: operación auxiliar privada
                 | - refreshMap: operación auxiliar privada
                 | - medida: operación auxiliar privada
                 | - value: operación auxiliar privada
                 | - readingTime: operación auxiliar privada
                 | # onStart: operación auxiliar protegida
                 | # onSaveInstanceState: operación auxiliar protegida
                 | # onDestroy: operación auxiliar protegida
                 |
                 --------------------------------------
```

### WelcomeActivity

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/WelcomeActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/WelcomeActivity.java).

```text
                 -------- WelcomeActivity --------
                 | - navigated: B
                 | - animator: Dato
                 | - intro: Intro
                 |
                 | # onCreate: operación auxiliar protegida
                 | - playIntro: operación auxiliar privada
                 |
                 |
a: Dato --> onAnimationEnd() -->
                 | - finishIntro: operación auxiliar privada
                 | - enter: operación auxiliar privada
                 | # onPause: operación auxiliar protegida
                 | # onResume: operación auxiliar protegida
                 | # onDestroy: operación auxiliar protegida
                 |
                 --------------------------------------
```

### WelcomeActivity.Intro

Implementación: [src/android/app/src/main/java/com/example/ozora/senda/ui/WelcomeActivity.java](../src/android/app/src/main/java/com/example/ozora/senda/ui/WelcomeActivity.java).

```text
                 -------- WelcomeActivity.Intro --------
                 | ~ progress: R
                 | ~ target: Dato
                 | ~ paint: Dato
                 | ~ bitmapPaint: Dato
                 | ~ forest: Dato
                 | ~ logo: Dato
                 | ~ route: Dato
                 | ~ trail: Dato
                 | ~ measure: Dato
                 | ~ position: [R]
                 |
                 | ~ Intro: operación auxiliar interna
                 | # onDraw: operación auxiliar protegida
                 |
                 --------------------------------------
```

### AccessScreensTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/AccessScreensTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/AccessScreensTest.java).

```text
                 -------- AccessScreensTest --------
                 |
                 |
                 |
                 loginReutilizaLaSesionVigente() -->
                 | - captura: operación auxiliar privada
                 |
                 |
                 accesoYRecuperacionValidanSinCrearSesion() -->
                 |
                 --------------------------------------
```

### AccountScreensTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/AccountScreensTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/AccountScreensTest.java).

```text
                 -------- AccountScreensTest --------
                 | - context: Entorno
                 | - worker: Worker
                 |
                 | - prefs: operación auxiliar privada
                 | - open: operación auxiliar privada
                 | - section: operación auxiliar privada
                 |
                 |
                 llaveroSinVincularDesvinculacionYAjustesDelPerfil() -->
                 |
                 |
                 unRecorridoActivoImpideDesvincularYLaRecepcionCaduca() -->
                 | - capture: operación auxiliar privada
                 |
                 --------------------------------------
```

### ColaMedicionesTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/ColaMedicionesTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/ColaMedicionesTest.java).

```text
                 -------- ColaMedicionesTest --------
                 |
                 |
                 |
                 actualizaSinBorrarLecturasAntiguas() -->
                 |
                 --------------------------------------
```

### ExampleInstrumentedTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/ExampleInstrumentedTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/ExampleInstrumentedTest.java).

```text
                 -------- ExampleInstrumentedTest --------
                 |
                 |
                 |
                 useAppContext() -->
                 |
                 --------------------------------------
```

### FinalScreensTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/FinalScreensTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/FinalScreensTest.java).

```text
                 -------- FinalScreensTest --------
                 | - context: Entorno
                 | - worker: Worker
                 | - server: Dato
                 | - thread: Dato
                 | - posts: Dato
                 | - postStatus: Z
                 | - history: Text
                 |
                 |
                 |
                 setup() -->
                 |
                 |
                 cleanup() -->
                 | - waitSync: operación auxiliar privada
                 |
                 |
                 retryDrainsMoreThanOneBatchAndPreservesOtherAccounts() -->
                 |
                 |
                 networkFailurePreservesQueueAndRetryConfirms() -->
                 |
                 |
                 securityAndPermissionsRenderWithBackNavigation() -->
                 |
                 |
                 historyReadsServerAndEmptyState() -->
                 | - awaitHistory: operación auxiliar privada
                 | - capture: operación auxiliar privada
                 |
                 --------------------------------------
```

### HomeMapScreensTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/HomeMapScreensTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/HomeMapScreensTest.java).

```text
                 -------- HomeMapScreensTest --------
                 |
                 |
                 |
                 mapaYFiltrosConservanElEstadoEntreSecciones() -->
                 |
                 |
                 calorAislaCuentaYFechasYAgrupaConcentraciones() -->
                 | - esperarMapa: operación auxiliar privada
                 | - captura: operación auxiliar privada
                 |
                 --------------------------------------
```

### PreparadorMedicionesTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/PreparadorMedicionesTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/PreparadorMedicionesTest.java).

```text
                 -------- PreparadorMedicionesTest --------
                 |
                 |
                 |
                 aceptaMasDeCuatroLecturasIgualesConPosicionRecienteSinMoverse() -->
                 |
                 --------------------------------------
```

### PreparadorTemperaturasTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/PreparadorTemperaturasTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/PreparadorTemperaturasTest.java).

```text
                 -------- PreparadorTemperaturasTest --------
                 |
                 | - trama: operación auxiliar privada
                 | - ubicacion: operación auxiliar privada
                 |
                 |
                 esperaGpsYConservaLaPosicionDeLaMuestraSinDuplicarla() -->
                 |
                 |
                 rechazaGpsAntiguoImprecisoInvalidoYOtroLlavero() -->
                 |
                 --------------------------------------
```

### RecorridoTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/RecorridoTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/RecorridoTest.java).

```text
                 -------- RecorridoTest --------
                 |
                 |
                 |
                 conservaElRecorridoYSusEstadisticasPorTrabajador() -->
                 |
                 |
                 historialYPaginacionSoloDevuelvenDatosDelTrabajadorYParque() -->
                 |
                 --------------------------------------
```

### RouteScreensTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/RouteScreensTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/RouteScreensTest.java).

```text
                 -------- RouteScreensTest --------
                 |
                 |
                 |
                 finalizarAbreElResumenConLasLecturasDeLaRuta() -->
                 |
                 --------------------------------------
```

### RoutesScreenTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/RoutesScreenTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/RoutesScreenTest.java).

```text
                 -------- RoutesScreenTest --------
                 |
                 | - insert: operación auxiliar privada
                 |
                 |
                 filtraPorInicioYCuentaSinDuplicarLimites() -->
                 |
                 |
                 tarjetasYFiltrosMuestranLosDatosDelPeriodo() -->
                 | - capture: operación auxiliar privada
                 |
                 --------------------------------------
```

### TemperatureQueueTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/TemperatureQueueTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/TemperatureQueueTest.java).

```text
                 -------- TemperatureQueueTest --------
                 |
                 |
                 |
                 versionCuatroConservaLecturasSinGpsComoHistoricoLocal() -->
                 |
                 |
                 migraVersionTresYConservaTemperaturasSinReenviarElHistorico() -->
                 |
                 --------------------------------------
```

### AccessFlowsTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/auth/AccessFlowsTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/auth/AccessFlowsTest.java).

```text
                 -------- AccessFlowsTest --------
                 | - context: Entorno
                 | - worker: Worker
                 |
                 | - capture: operación auxiliar privada
                 |
                 |
                 recuperacionValidaCamposYConservaPasoSinEnviarPeticiones() -->
                 |
                 |
                 biometriaSePuedeOmitirSinGuardarUnaCredencial() -->
                 |
                 |
                 entradaManualQrRechazaErroresYDevuelveCodigoNormalizado() -->
                 |
                 --------------------------------------
```

### SessionPersistenceTest

Implementación: [src/android/app/src/androidTest/java/com/example/ozora/senda/auth/SessionPersistenceTest.java](../src/android/app/src/androidTest/java/com/example/ozora/senda/auth/SessionPersistenceTest.java).

```text
                 -------- SessionPersistenceTest --------
                 |
                 |
                 |
                 restauraLaSesionYElCierreLaElimina() -->
                 |
                 --------------------------------------
```

### ExampleUnitTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/ExampleUnitTest.java](../src/android/app/src/test/java/com/example/ozora/senda/ExampleUnitTest.java).

```text
                 -------- ExampleUnitTest --------
                 |
                 |
                 |
                 addition_isCorrect() -->
                 |
                 --------------------------------------
```

### RecoveryTokenTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/auth/RecoveryTokenTest.java](../src/android/app/src/test/java/com/example/ozora/senda/auth/RecoveryTokenTest.java).

```text
                 -------- RecoveryTokenTest --------
                 | - token: Text
                 |
                 |
                 |
                 aceptaTokenCompletoYEnlaceDelServidor() -->
                 |
                 |
                 rechazaCodigosCortosYFormatosAjenos() -->
                 |
                 |
                 rechazaTokensAmbiguosYFragmentosMalformados() -->
                 |
                 |
                 extraerNoDependeDeContactarConElHost() -->
                 |
                 --------------------------------------
```

### SessionManagerTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/auth/SessionManagerTest.java](../src/android/app/src/test/java/com/example/ozora/senda/auth/SessionManagerTest.java).

```text
                 -------- SessionManagerTest --------
                 |
                 |
                 |
                 limpiar() -->
                 |
                 |
                 requiereCredencialYTrabajadorReal() -->
                 |
                 |
                 caducidadYCierreImpidenReutilizarLaSesion() -->
                 |
                 |
                 consultarLaSesionConservaLaIdentidadHastaCerrar() -->
                 |
                 --------------------------------------
```

### IBeaconParserTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/bluetooth/IBeaconParserTest.java](../src/android/app/src/test/java/com/example/ozora/senda/bluetooth/IBeaconParserTest.java).

```text
                 -------- IBeaconParserTest --------
                 |
                 | - trama: operación auxiliar privada
                 |
                 |
                 conservaIdentidadContadorYUnidades() -->
                 |
                 |
                 rechazaUuidFormatoYLongitudAjenos() -->
                 |
                 |
                 noInventaNombreNiConvierteOtroTipoEnOzono() -->
                 |
                 --------------------------------------
```

### TelemetriaTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/bluetooth/TelemetriaTest.java](../src/android/app/src/test/java/com/example/ozora/senda/bluetooth/TelemetriaTest.java).

```text
                 -------- TelemetriaTest --------
                 |
                 | - trama: operación auxiliar privada
                 |
                 |
                 majorDirectoYUnidades() -->
                 |
                 |
                 recibeLaSecuenciaRealDelMicroConContador() -->
                 |
                 |
                 valoresDesconocidosYLimites() -->
                 |
                 |
                 caducaCadaLecturaYSeparaLlaveros() -->
                 |
                 --------------------------------------
```

### ControlContadoresTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/integration/ControlContadoresTest.java](../src/android/app/src/test/java/com/example/ozora/senda/integration/ControlContadoresTest.java).

```text
                 -------- ControlContadoresTest --------
                 |
                 |
                 |
                 rechazaAnuncioInmediato() -->
                 |
                 |
                 permiteVueltaYReinicio() -->
                 |
                 |
                 separaDispositivos() -->
                 |
                 --------------------------------------
```

### ControlLecturasSinContadorTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/integration/ControlLecturasSinContadorTest.java](../src/android/app/src/test/java/com/example/ozora/senda/integration/ControlLecturasSinContadorTest.java).

```text
                 -------- ControlLecturasSinContadorTest --------
                 |
                 |
                 |
                 descartaRafagaPeroAceptaLaSiguienteAunqueElValorSeaIgual() -->
                 |
                 |
                 contadorLocalValidoParaContrato() -->
                 |
                 --------------------------------------
```

### MedicionAmbientalTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/model/MedicionAmbientalTest.java](../src/android/app/src/test/java/com/example/ozora/senda/model/MedicionAmbientalTest.java).

```text
                 -------- MedicionAmbientalTest --------
                 |
                 |
                 |
                 convierteAConcentracionPpm() -->
                 |
                 --------------------------------------
```

### ApiContractTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/network/ApiContractTest.java](../src/android/app/src/test/java/com/example/ozora/senda/network/ApiContractTest.java).

```text
                 -------- ApiContractTest --------
                 |
                 | - entrar: operación auxiliar privada
                 |
                 |
                 trabajadorEnviaYJefeRecibe() -->
                 |
                 |
                 releaseRechazaHttp() -->
                 |
                 --------------------------------------
```

### LogicaFakePayloadTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/network/LogicaFakePayloadTest.java](../src/android/app/src/test/java/com/example/ozora/senda/network/LogicaFakePayloadTest.java).

```text
                 -------- LogicaFakePayloadTest --------
                 |
                 |
                 |
                 temperaturaSeEnviaEnGradosConSignoYCoordenadas() -->
                 | ~ noEnviaTemperaturaNoDisponible: operación auxiliar interna
                 | ~ rechazaTemperaturaSinCoordenadasValidas: operación auxiliar interna
                 |
                 |
                 contratoConservaFechaUnidadYPrecision() -->
                 | ~ rechazaCoordenadaNoFinita: operación auxiliar interna
                 |
                 --------------------------------------
```

### LogicaFakeTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/network/LogicaFakeTest.java](../src/android/app/src/test/java/com/example/ozora/senda/network/LogicaFakeTest.java).

```text
                 -------- LogicaFakeTest --------
                 | - servidor: Dato
                 | - receptor: Dato
                 | - errorServidor: Dato
                 | - logica: LogicaFake
                 | - metodo: Text
                 | - ruta: Text
                 | - autorizacion: Text
                 | - cuerpo: Text
                 | - estado: Z
                 | - respuesta: Text
                 |
                 |
                 |
                 preparar() -->
                 |
                 |
                 cerrar() -->
                 | - linea: operación auxiliar privada
                 |
                 |
                 historialAutenticadoConservaCursorSinAlterarlo() -->
                 |
                 |
                 guardarMedicionConservaContratoYConfirmacion() -->
                 |
                 |
                 sesionYRecuperacionUsanLasRutasYCredencialesAdecuadas() -->
                 |
                 |
                 propagaErroresDelServidorSinConfirmarGuardado() -->
                 |
                 |
                 requiereConfirmacionExplicitaAntesDeDarPorGuardadaUnaLectura() -->
                 |
                 |
                 perfilYLlaveroUsanCuentaAutenticada() -->
                 |
                 |
                 temperaturaUsaElEndpointAutenticadoYExigeConfirmacion() -->
                 | - comprobar: operación auxiliar privada
                 |
                 --------------------------------------
```

### RecoveryContractTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/network/RecoveryContractTest.java](../src/android/app/src/test/java/com/example/ozora/senda/network/RecoveryContractTest.java).

```text
                 -------- RecoveryContractTest --------
                 |
                 | - responder: operación auxiliar privada
                 |
                 |
                 solicitudAceptadaYLimiteDeIntentos() -->
                 |
                 --------------------------------------
```

### QrLlaveroParserTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/qr/QrLlaveroParserTest.java](../src/android/app/src/test/java/com/example/ozora/senda/qr/QrLlaveroParserTest.java).

```text
                 -------- QrLlaveroParserTest --------
                 |
                 |
                 |
                 permiteCodigosSenda() -->
                 |
                 |
                 rechazaOtrosCodigos() -->
                 |
                 --------------------------------------
```

### RoutePeriodTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/routes/RoutePeriodTest.java](../src/android/app/src/test/java/com/example/ozora/senda/routes/RoutePeriodTest.java).

```text
                 -------- RoutePeriodTest --------
                 | - zone: Dato
                 |
                 | - time: operación auxiliar privada
                 |
                 |
                 semanaEmpiezaElLunesYSieteDiasIncluyeHoy() -->
                 |
                 |
                 cambioDeHoraMantieneLosDiasDelCalendario() -->
                 |
                 --------------------------------------
```

### KeyringStatusTest

Implementación: [src/android/app/src/test/java/com/example/ozora/senda/ui/KeyringStatusTest.java](../src/android/app/src/test/java/com/example/ozora/senda/ui/KeyringStatusTest.java).

```text
                 -------- KeyringStatusTest --------
                 |
                 |
                 |
                 requiereRecorridoYAnuncioDelServicioActual() -->
                 |
                 |
                 elSilencioCaducaEnElLimiteYDescartaRelojesIncompatibles() -->
                 |
                 --------------------------------------
```

### home

Implementación: [src/android/app/src/main/assets/map/home.html](../src/android/app/src/main/assets/map/home.html).

```text
                 -------- home --------
                 |
                 | - drawHeat: operación auxiliar privada
                 |
                 --------------------------------------
```

### route

Implementación: [src/android/app/src/main/assets/map/route.html](../src/android/app/src/main/assets/map/route.html).

```text
                 -------- route --------
                 |
                 | - draw: operación auxiliar privada
                 |
                 --------------------------------------
```

### Recursos y archivos de soporte

- [`src/android/app/src/main/AndroidManifest.xml`](../src/android/app/src/main/AndroidManifest.xml).
- [`src/android/app/src/main/assets/map/LICENSE`](../src/android/app/src/main/assets/map/LICENSE).
- [`src/android/app/src/main/assets/map/home.html`](../src/android/app/src/main/assets/map/home.html).
- [`src/android/app/src/main/assets/map/leaflet.css`](../src/android/app/src/main/assets/map/leaflet.css).
- [`src/android/app/src/main/assets/map/route.html`](../src/android/app/src/main/assets/map/route.html).
- [`src/android/app/src/main/res/color/home_period_background.xml`](../src/android/app/src/main/res/color/home_period_background.xml).
- [`src/android/app/src/main/res/color/home_period_text.xml`](../src/android/app/src/main/res/color/home_period_text.xml).
- [`src/android/app/src/main/res/color/s_nav_item.xml`](../src/android/app/src/main/res/color/s_nav_item.xml).
- [`src/android/app/src/main/res/color/s_switch_track.xml`](../src/android/app/src/main/res/color/s_switch_track.xml).
- [`src/android/app/src/main/res/drawable-nodpi/senda_forest.jpg`](../src/android/app/src/main/res/drawable-nodpi/senda_forest.jpg).
- [`src/android/app/src/main/res/drawable-nodpi/senda_keyring.png`](../src/android/app/src/main/res/drawable-nodpi/senda_keyring.png).
- [`src/android/app/src/main/res/drawable-nodpi/senda_logo.png`](../src/android/app/src/main/res/drawable-nodpi/senda_logo.png).
- [`src/android/app/src/main/res/drawable-nodpi/senda_map_texture.jpg`](../src/android/app/src/main/res/drawable-nodpi/senda_map_texture.jpg).
- [`src/android/app/src/main/res/drawable/account_avatar.xml`](../src/android/app/src/main/res/drawable/account_avatar.xml).
- [`src/android/app/src/main/res/drawable/account_card.xml`](../src/android/app/src/main/res/drawable/account_card.xml).
- [`src/android/app/src/main/res/drawable/account_chevron.xml`](../src/android/app/src/main/res/drawable/account_chevron.xml).
- [`src/android/app/src/main/res/drawable/account_input.xml`](../src/android/app/src/main/res/drawable/account_input.xml).
- [`src/android/app/src/main/res/drawable/auth_card.xml`](../src/android/app/src/main/res/drawable/auth_card.xml).
- [`src/android/app/src/main/res/drawable/auth_input.xml`](../src/android/app/src/main/res/drawable/auth_input.xml).
- [`src/android/app/src/main/res/drawable/auth_landscape.xml`](../src/android/app/src/main/res/drawable/auth_landscape.xml).
- [`src/android/app/src/main/res/drawable/auth_logo.xml`](../src/android/app/src/main/res/drawable/auth_logo.xml).
- [`src/android/app/src/main/res/drawable/auth_mail.xml`](../src/android/app/src/main/res/drawable/auth_mail.xml).
- [`src/android/app/src/main/res/drawable/bio_fingerprint.xml`](../src/android/app/src/main/res/drawable/bio_fingerprint.xml).
- [`src/android/app/src/main/res/drawable/glass_panel.xml`](../src/android/app/src/main/res/drawable/glass_panel.xml).
- [`src/android/app/src/main/res/drawable/home_card.xml`](../src/android/app/src/main/res/drawable/home_card.xml).
- [`src/android/app/src/main/res/drawable/home_eye.xml`](../src/android/app/src/main/res/drawable/home_eye.xml).
- [`src/android/app/src/main/res/drawable/home_eye_off.xml`](../src/android/app/src/main/res/drawable/home_eye_off.xml).
- [`src/android/app/src/main/res/drawable/home_gradient.xml`](../src/android/app/src/main/res/drawable/home_gradient.xml).
- [`src/android/app/src/main/res/drawable/home_history.xml`](../src/android/app/src/main/res/drawable/home_history.xml).
- [`src/android/app/src/main/res/drawable/home_home.xml`](../src/android/app/src/main/res/drawable/home_home.xml).
- [`src/android/app/src/main/res/drawable/home_location_dot.xml`](../src/android/app/src/main/res/drawable/home_location_dot.xml).
- [`src/android/app/src/main/res/drawable/home_pill.xml`](../src/android/app/src/main/res/drawable/home_pill.xml).
- [`src/android/app/src/main/res/drawable/home_route.xml`](../src/android/app/src/main/res/drawable/home_route.xml).
- [`src/android/app/src/main/res/drawable/home_sensor.xml`](../src/android/app/src/main/res/drawable/home_sensor.xml).
- [`src/android/app/src/main/res/drawable/home_settings.xml`](../src/android/app/src/main/res/drawable/home_settings.xml).
- [`src/android/app/src/main/res/drawable/home_sheet.xml`](../src/android/app/src/main/res/drawable/home_sheet.xml).
- [`src/android/app/src/main/res/drawable/ic_back.xml`](../src/android/app/src/main/res/drawable/ic_back.xml).
- [`src/android/app/src/main/res/drawable/ic_launcher_background.xml`](../src/android/app/src/main/res/drawable/ic_launcher_background.xml).
- [`src/android/app/src/main/res/drawable/ic_launcher_foreground.xml`](../src/android/app/src/main/res/drawable/ic_launcher_foreground.xml).
- [`src/android/app/src/main/res/drawable/ic_s_back.xml`](../src/android/app/src/main/res/drawable/ic_s_back.xml).
- [`src/android/app/src/main/res/drawable/ic_s_battery.xml`](../src/android/app/src/main/res/drawable/ic_s_battery.xml).
- [`src/android/app/src/main/res/drawable/ic_s_bell.xml`](../src/android/app/src/main/res/drawable/ic_s_bell.xml).
- [`src/android/app/src/main/res/drawable/ic_s_bluetooth.xml`](../src/android/app/src/main/res/drawable/ic_s_bluetooth.xml).
- [`src/android/app/src/main/res/drawable/ic_s_camera.xml`](../src/android/app/src/main/res/drawable/ic_s_camera.xml).
- [`src/android/app/src/main/res/drawable/ic_s_chat.xml`](../src/android/app/src/main/res/drawable/ic_s_chat.xml).
- [`src/android/app/src/main/res/drawable/ic_s_check_circle.xml`](../src/android/app/src/main/res/drawable/ic_s_check_circle.xml).
- [`src/android/app/src/main/res/drawable/ic_s_chevron.xml`](../src/android/app/src/main/res/drawable/ic_s_chevron.xml).
- [`src/android/app/src/main/res/drawable/ic_s_chevron_down.xml`](../src/android/app/src/main/res/drawable/ic_s_chevron_down.xml).
- [`src/android/app/src/main/res/drawable/ic_s_clock.xml`](../src/android/app/src/main/res/drawable/ic_s_clock.xml).
- [`src/android/app/src/main/res/drawable/ic_s_dot.xml`](../src/android/app/src/main/res/drawable/ic_s_dot.xml).
- [`src/android/app/src/main/res/drawable/ic_s_dot_ring.xml`](../src/android/app/src/main/res/drawable/ic_s_dot_ring.xml).
- [`src/android/app/src/main/res/drawable/ic_s_edit.xml`](../src/android/app/src/main/res/drawable/ic_s_edit.xml).
- [`src/android/app/src/main/res/drawable/ic_s_eye.xml`](../src/android/app/src/main/res/drawable/ic_s_eye.xml).
- [`src/android/app/src/main/res/drawable/ic_s_eye_off.xml`](../src/android/app/src/main/res/drawable/ic_s_eye_off.xml).
- [`src/android/app/src/main/res/drawable/ic_s_fingerprint.xml`](../src/android/app/src/main/res/drawable/ic_s_fingerprint.xml).
- [`src/android/app/src/main/res/drawable/ic_s_gear.xml`](../src/android/app/src/main/res/drawable/ic_s_gear.xml).
- [`src/android/app/src/main/res/drawable/ic_s_help.xml`](../src/android/app/src/main/res/drawable/ic_s_help.xml).
- [`src/android/app/src/main/res/drawable/ic_s_home.xml`](../src/android/app/src/main/res/drawable/ic_s_home.xml).
- [`src/android/app/src/main/res/drawable/ic_s_keyboard.xml`](../src/android/app/src/main/res/drawable/ic_s_keyboard.xml).
- [`src/android/app/src/main/res/drawable/ic_s_layers.xml`](../src/android/app/src/main/res/drawable/ic_s_layers.xml).
- [`src/android/app/src/main/res/drawable/ic_s_lock.xml`](../src/android/app/src/main/res/drawable/ic_s_lock.xml).
- [`src/android/app/src/main/res/drawable/ic_s_logout.xml`](../src/android/app/src/main/res/drawable/ic_s_logout.xml).
- [`src/android/app/src/main/res/drawable/ic_s_mail.xml`](../src/android/app/src/main/res/drawable/ic_s_mail.xml).
- [`src/android/app/src/main/res/drawable/ic_s_navigate.xml`](../src/android/app/src/main/res/drawable/ic_s_navigate.xml).
- [`src/android/app/src/main/res/drawable/ic_s_notification.xml`](../src/android/app/src/main/res/drawable/ic_s_notification.xml).
- [`src/android/app/src/main/res/drawable/ic_s_pin.xml`](../src/android/app/src/main/res/drawable/ic_s_pin.xml).
- [`src/android/app/src/main/res/drawable/ic_s_play.xml`](../src/android/app/src/main/res/drawable/ic_s_play.xml).
- [`src/android/app/src/main/res/drawable/ic_s_qr.xml`](../src/android/app/src/main/res/drawable/ic_s_qr.xml).
- [`src/android/app/src/main/res/drawable/ic_s_stop.xml`](../src/android/app/src/main/res/drawable/ic_s_stop.xml).
- [`src/android/app/src/main/res/drawable/ic_s_sun.xml`](../src/android/app/src/main/res/drawable/ic_s_sun.xml).
- [`src/android/app/src/main/res/drawable/ic_s_user.xml`](../src/android/app/src/main/res/drawable/ic_s_user.xml).
- [`src/android/app/src/main/res/drawable/ic_s_wifi.xml`](../src/android/app/src/main/res/drawable/ic_s_wifi.xml).
- [`src/android/app/src/main/res/drawable/keyring_device.xml`](../src/android/app/src/main/res/drawable/keyring_device.xml).
- [`src/android/app/src/main/res/drawable/keyring_halo.xml`](../src/android/app/src/main/res/drawable/keyring_halo.xml).
- [`src/android/app/src/main/res/drawable/qr_frame.xml`](../src/android/app/src/main/res/drawable/qr_frame.xml).
- [`src/android/app/src/main/res/drawable/qr_panel.xml`](../src/android/app/src/main/res/drawable/qr_panel.xml).
- [`src/android/app/src/main/res/drawable/s_card.xml`](../src/android/app/src/main/res/drawable/s_card.xml).
- [`src/android/app/src/main/res/drawable/s_card_glass.xml`](../src/android/app/src/main/res/drawable/s_card_glass.xml).
- [`src/android/app/src/main/res/drawable/s_card_outline.xml`](../src/android/app/src/main/res/drawable/s_card_outline.xml).
- [`src/android/app/src/main/res/drawable/s_chat_button.xml`](../src/android/app/src/main/res/drawable/s_chat_button.xml).
- [`src/android/app/src/main/res/drawable/s_circle_ink.xml`](../src/android/app/src/main/res/drawable/s_circle_ink.xml).
- [`src/android/app/src/main/res/drawable/s_circle_tile.xml`](../src/android/app/src/main/res/drawable/s_circle_tile.xml).
- [`src/android/app/src/main/res/drawable/s_circle_white.xml`](../src/android/app/src/main/res/drawable/s_circle_white.xml).
- [`src/android/app/src/main/res/drawable/s_gradient_o3.xml`](../src/android/app/src/main/res/drawable/s_gradient_o3.xml).
- [`src/android/app/src/main/res/drawable/s_halo.xml`](../src/android/app/src/main/res/drawable/s_halo.xml).
- [`src/android/app/src/main/res/drawable/s_input.xml`](../src/android/app/src/main/res/drawable/s_input.xml).
- [`src/android/app/src/main/res/drawable/s_nav_bg.xml`](../src/android/app/src/main/res/drawable/s_nav_bg.xml).
- [`src/android/app/src/main/res/drawable/s_pill.xml`](../src/android/app/src/main/res/drawable/s_pill.xml).
- [`src/android/app/src/main/res/drawable/s_popup.xml`](../src/android/app/src/main/res/drawable/s_popup.xml).
- [`src/android/app/src/main/res/drawable/s_progress_track.xml`](../src/android/app/src/main/res/drawable/s_progress_track.xml).
- [`src/android/app/src/main/res/drawable/s_qr_bg.xml`](../src/android/app/src/main/res/drawable/s_qr_bg.xml).
- [`src/android/app/src/main/res/drawable/s_qr_frame.xml`](../src/android/app/src/main/res/drawable/s_qr_frame.xml).
- [`src/android/app/src/main/res/drawable/s_route_thumb.xml`](../src/android/app/src/main/res/drawable/s_route_thumb.xml).
- [`src/android/app/src/main/res/drawable/s_segment_track.xml`](../src/android/app/src/main/res/drawable/s_segment_track.xml).
- [`src/android/app/src/main/res/drawable/s_sheet.xml`](../src/android/app/src/main/res/drawable/s_sheet.xml).
- [`src/android/app/src/main/res/drawable/s_stat_tile.xml`](../src/android/app/src/main/res/drawable/s_stat_tile.xml).
- [`src/android/app/src/main/res/drawable/s_thumb.xml`](../src/android/app/src/main/res/drawable/s_thumb.xml).
- [`src/android/app/src/main/res/drawable/s_tile.xml`](../src/android/app/src/main/res/drawable/s_tile.xml).
- [`src/android/app/src/main/res/drawable/s_tile_large.xml`](../src/android/app/src/main/res/drawable/s_tile_large.xml).
- [`src/android/app/src/main/res/drawable/senda_test_card.xml`](../src/android/app/src/main/res/drawable/senda_test_card.xml).
- [`src/android/app/src/main/res/drawable/senda_test_note.xml`](../src/android/app/src/main/res/drawable/senda_test_note.xml).
- [`src/android/app/src/main/res/font/inter.xml`](../src/android/app/src/main/res/font/inter.xml).
- [`src/android/app/src/main/res/font/inter_bold.ttf`](../src/android/app/src/main/res/font/inter_bold.ttf).
- [`src/android/app/src/main/res/font/inter_extrabold.ttf`](../src/android/app/src/main/res/font/inter_extrabold.ttf).
- [`src/android/app/src/main/res/font/inter_heavy.xml`](../src/android/app/src/main/res/font/inter_heavy.xml).
- [`src/android/app/src/main/res/font/inter_medium.ttf`](../src/android/app/src/main/res/font/inter_medium.ttf).
- [`src/android/app/src/main/res/font/inter_regular.ttf`](../src/android/app/src/main/res/font/inter_regular.ttf).
- [`src/android/app/src/main/res/layout/activity_account.xml`](../src/android/app/src/main/res/layout/activity_account.xml).
- [`src/android/app/src/main/res/layout/activity_auth.xml`](../src/android/app/src/main/res/layout/activity_auth.xml).
- [`src/android/app/src/main/res/layout/activity_biometric_setup.xml`](../src/android/app/src/main/res/layout/activity_biometric_setup.xml).
- [`src/android/app/src/main/res/layout/activity_ble_test.xml`](../src/android/app/src/main/res/layout/activity_ble_test.xml).
- [`src/android/app/src/main/res/layout/activity_first_password.xml`](../src/android/app/src/main/res/layout/activity_first_password.xml).
- [`src/android/app/src/main/res/layout/activity_link_keyring.xml`](../src/android/app/src/main/res/layout/activity_link_keyring.xml).
- [`src/android/app/src/main/res/layout/activity_llavero_flow_test.xml`](../src/android/app/src/main/res/layout/activity_llavero_flow_test.xml).
- [`src/android/app/src/main/res/layout/activity_main.xml`](../src/android/app/src/main/res/layout/activity_main.xml).
- [`src/android/app/src/main/res/layout/activity_permissions.xml`](../src/android/app/src/main/res/layout/activity_permissions.xml).
- [`src/android/app/src/main/res/layout/activity_qr_test.xml`](../src/android/app/src/main/res/layout/activity_qr_test.xml).
- [`src/android/app/src/main/res/layout/activity_recovery.xml`](../src/android/app/src/main/res/layout/activity_recovery.xml).
- [`src/android/app/src/main/res/layout/activity_security.xml`](../src/android/app/src/main/res/layout/activity_security.xml).
- [`src/android/app/src/main/res/layout/activity_welcome.xml`](../src/android/app/src/main/res/layout/activity_welcome.xml).
- [`src/android/app/src/main/res/layout/item_route.xml`](../src/android/app/src/main/res/layout/item_route.xml).
- [`src/android/app/src/main/res/layout/main_bottom_navigation.xml`](../src/android/app/src/main/res/layout/main_bottom_navigation.xml).
- [`src/android/app/src/main/res/layout/section_historial.xml`](../src/android/app/src/main/res/layout/section_historial.xml).
- [`src/android/app/src/main/res/layout/section_inicio.xml`](../src/android/app/src/main/res/layout/section_inicio.xml).
- [`src/android/app/src/main/res/layout/section_mas.xml`](../src/android/app/src/main/res/layout/section_mas.xml).
- [`src/android/app/src/main/res/layout/section_rutas.xml`](../src/android/app/src/main/res/layout/section_rutas.xml).
- [`src/android/app/src/main/res/layout/section_sensor.xml`](../src/android/app/src/main/res/layout/section_sensor.xml).
- [`src/android/app/src/main/res/menu/main_navigation.xml`](../src/android/app/src/main/res/menu/main_navigation.xml).
- [`src/android/app/src/main/res/mipmap-anydpi-v26/ic_launcher.xml`](../src/android/app/src/main/res/mipmap-anydpi-v26/ic_launcher.xml).
- [`src/android/app/src/main/res/mipmap-anydpi-v26/ic_launcher_round.xml`](../src/android/app/src/main/res/mipmap-anydpi-v26/ic_launcher_round.xml).
- [`src/android/app/src/main/res/mipmap-anydpi-v26/ic_senda.xml`](../src/android/app/src/main/res/mipmap-anydpi-v26/ic_senda.xml).
- [`src/android/app/src/main/res/mipmap-anydpi-v26/ic_senda_round.xml`](../src/android/app/src/main/res/mipmap-anydpi-v26/ic_senda_round.xml).
- [`src/android/app/src/main/res/mipmap-hdpi/ic_launcher.webp`](../src/android/app/src/main/res/mipmap-hdpi/ic_launcher.webp).
- [`src/android/app/src/main/res/mipmap-hdpi/ic_launcher_round.webp`](../src/android/app/src/main/res/mipmap-hdpi/ic_launcher_round.webp).
- [`src/android/app/src/main/res/mipmap-hdpi/ic_senda.png`](../src/android/app/src/main/res/mipmap-hdpi/ic_senda.png).
- [`src/android/app/src/main/res/mipmap-hdpi/ic_senda_foreground.png`](../src/android/app/src/main/res/mipmap-hdpi/ic_senda_foreground.png).
- [`src/android/app/src/main/res/mipmap-hdpi/ic_senda_round.png`](../src/android/app/src/main/res/mipmap-hdpi/ic_senda_round.png).
- [`src/android/app/src/main/res/mipmap-mdpi/ic_launcher.webp`](../src/android/app/src/main/res/mipmap-mdpi/ic_launcher.webp).
- [`src/android/app/src/main/res/mipmap-mdpi/ic_launcher_round.webp`](../src/android/app/src/main/res/mipmap-mdpi/ic_launcher_round.webp).
- [`src/android/app/src/main/res/mipmap-mdpi/ic_senda.png`](../src/android/app/src/main/res/mipmap-mdpi/ic_senda.png).
- [`src/android/app/src/main/res/mipmap-mdpi/ic_senda_foreground.png`](../src/android/app/src/main/res/mipmap-mdpi/ic_senda_foreground.png).
- [`src/android/app/src/main/res/mipmap-mdpi/ic_senda_round.png`](../src/android/app/src/main/res/mipmap-mdpi/ic_senda_round.png).
- [`src/android/app/src/main/res/mipmap-xhdpi/ic_launcher.webp`](../src/android/app/src/main/res/mipmap-xhdpi/ic_launcher.webp).
- [`src/android/app/src/main/res/mipmap-xhdpi/ic_launcher_round.webp`](../src/android/app/src/main/res/mipmap-xhdpi/ic_launcher_round.webp).
- [`src/android/app/src/main/res/mipmap-xhdpi/ic_senda.png`](../src/android/app/src/main/res/mipmap-xhdpi/ic_senda.png).
- [`src/android/app/src/main/res/mipmap-xhdpi/ic_senda_foreground.png`](../src/android/app/src/main/res/mipmap-xhdpi/ic_senda_foreground.png).
- [`src/android/app/src/main/res/mipmap-xhdpi/ic_senda_round.png`](../src/android/app/src/main/res/mipmap-xhdpi/ic_senda_round.png).
- [`src/android/app/src/main/res/mipmap-xxhdpi/ic_launcher.webp`](../src/android/app/src/main/res/mipmap-xxhdpi/ic_launcher.webp).
- [`src/android/app/src/main/res/mipmap-xxhdpi/ic_launcher_round.webp`](../src/android/app/src/main/res/mipmap-xxhdpi/ic_launcher_round.webp).
- [`src/android/app/src/main/res/mipmap-xxhdpi/ic_senda.png`](../src/android/app/src/main/res/mipmap-xxhdpi/ic_senda.png).
- [`src/android/app/src/main/res/mipmap-xxhdpi/ic_senda_foreground.png`](../src/android/app/src/main/res/mipmap-xxhdpi/ic_senda_foreground.png).
- [`src/android/app/src/main/res/mipmap-xxhdpi/ic_senda_round.png`](../src/android/app/src/main/res/mipmap-xxhdpi/ic_senda_round.png).
- [`src/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.webp`](../src/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.webp).
- [`src/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher_round.webp`](../src/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher_round.webp).
- [`src/android/app/src/main/res/mipmap-xxxhdpi/ic_senda.png`](../src/android/app/src/main/res/mipmap-xxxhdpi/ic_senda.png).
- [`src/android/app/src/main/res/mipmap-xxxhdpi/ic_senda_foreground.png`](../src/android/app/src/main/res/mipmap-xxxhdpi/ic_senda_foreground.png).
- [`src/android/app/src/main/res/mipmap-xxxhdpi/ic_senda_round.png`](../src/android/app/src/main/res/mipmap-xxxhdpi/ic_senda_round.png).
- [`src/android/app/src/main/res/values/colors.xml`](../src/android/app/src/main/res/values/colors.xml).
- [`src/android/app/src/main/res/values/strings.xml`](../src/android/app/src/main/res/values/strings.xml).
- [`src/android/app/src/main/res/values/strings_access_flows.xml`](../src/android/app/src/main/res/values/strings_access_flows.xml).
- [`src/android/app/src/main/res/values/strings_account.xml`](../src/android/app/src/main/res/values/strings_account.xml).
- [`src/android/app/src/main/res/values/strings_auth.xml`](../src/android/app/src/main/res/values/strings_auth.xml).
- [`src/android/app/src/main/res/values/strings_home_map.xml`](../src/android/app/src/main/res/values/strings_home_map.xml).
- [`src/android/app/src/main/res/values/strings_main.xml`](../src/android/app/src/main/res/values/strings_main.xml).
- [`src/android/app/src/main/res/values/strings_routes.xml`](../src/android/app/src/main/res/values/strings_routes.xml).
- [`src/android/app/src/main/res/values/strings_telemetry.xml`](../src/android/app/src/main/res/values/strings_telemetry.xml).
- [`src/android/app/src/main/res/values/styles_access_flows.xml`](../src/android/app/src/main/res/values/styles_access_flows.xml).
- [`src/android/app/src/main/res/values/styles_account.xml`](../src/android/app/src/main/res/values/styles_account.xml).
- [`src/android/app/src/main/res/values/styles_auth.xml`](../src/android/app/src/main/res/values/styles_auth.xml).
- [`src/android/app/src/main/res/values/styles_details.xml`](../src/android/app/src/main/res/values/styles_details.xml).
- [`src/android/app/src/main/res/values/styles_home.xml`](../src/android/app/src/main/res/values/styles_home.xml).
- [`src/android/app/src/main/res/values/styles_keyring.xml`](../src/android/app/src/main/res/values/styles_keyring.xml).
- [`src/android/app/src/main/res/values/styles_main.xml`](../src/android/app/src/main/res/values/styles_main.xml).
- [`src/android/app/src/main/res/values/styles_routes.xml`](../src/android/app/src/main/res/values/styles_routes.xml).
- [`src/android/app/src/main/res/values/themes.xml`](../src/android/app/src/main/res/values/themes.xml).
- [`src/android/app/src/main/res/xml/backup_rules.xml`](../src/android/app/src/main/res/xml/backup_rules.xml).
- [`src/android/app/src/main/res/xml/data_extraction_rules.xml`](../src/android/app/src/main/res/xml/data_extraction_rules.xml).
- [`src/android/app/src/main/res/xml/fotos_paths.xml`](../src/android/app/src/main/res/xml/fotos_paths.xml).
- [`src/android/.gitignore`](../src/android/.gitignore).
- [`src/android/app/.gitignore`](../src/android/app/.gitignore).
- [`src/android/app/build.gradle`](../src/android/app/build.gradle).
- [`src/android/app/proguard-rules.pro`](../src/android/app/proguard-rules.pro).
- [`src/android/app/src/debug/AndroidManifest.xml`](../src/android/app/src/debug/AndroidManifest.xml).
- [`src/android/app/src/debug/res/xml/red_emulador.xml`](../src/android/app/src/debug/res/xml/red_emulador.xml).
- [`src/android/build.gradle`](../src/android/build.gradle).
- [`src/android/gradle.properties`](../src/android/gradle.properties).
- [`src/android/gradle/libs.versions.toml`](../src/android/gradle/libs.versions.toml).
- [`src/android/gradle/wrapper/gradle-wrapper.jar`](../src/android/gradle/wrapper/gradle-wrapper.jar).
- [`src/android/gradle/wrapper/gradle-wrapper.properties`](../src/android/gradle/wrapper/gradle-wrapper.properties).
- [`src/android/gradlew`](../src/android/gradlew).
- [`src/android/gradlew.bat`](../src/android/gradlew.bat).
- [`src/android/settings.gradle`](../src/android/settings.gradle).

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: Java, XML y Gradle; JavaScript/HTML solo en los recursos de mapas.
- Ubicación de implementación: `src/android/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/android_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
