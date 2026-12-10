# Prompt para generar android mediante Spec Driven Development

## Rol y objetivo

Actúa como desarrollador del componente `android` de SENDA. Genera o actualiza `src/android/` siguiendo la especificación adjunta `doc/android_design.md`. Alcance: auth, bluetooth, integration, location, model, network, qr, routes, statistics y ui; recursos XML/Leaflet y configuración Gradle. El diseño es la fuente de verdad: este prompt organiza su implementación, no reemplaza sus contratos.

## Entradas que se entregan junto a este prompt

- [Diseño del componente](../android_design.md), completo: Diseño del Componente, Aclaraciones del Diseño y Reglas Generales, incluidos los bloques de todas las clases y módulos.
- [Plantilla y notación docente](../materiales/referencias/plantilla-sdd.md).
- [README](../../README.md), para alcance Sprint 3, adelantos Sprint 4 y comandos de validación.
- Código y pruebas existentes si se trata de una modificación; recursos visuales y dependencias versionadas necesarios. Si se genera desde una carpeta vacía, los diseños de las dependencias deben acompañar al principal.
- No se adjuntan local.php, contraseñas, sesiones, datos personales ni claves de proveedor.

## 1. /specify — Contratos y aceptación

Antes de escribir código, interpreta cada diagrama vertical del diseño: estado junto a la barra, entradas a la izquierda, resultado debajo con `<--`, operaciones estáticas con `--x` y auxiliares privados resumidos. No convertir la especificación en un listado de líneas del código ni expandir los auxiliares para simular una API pública. Extrae cada clase/módulo, operación, visibilidad, entrada, salida, efecto y error. Conserva sobrecargas, interfaces y relaciones. Expón una matriz `requisito → clase/operación → criterio observable → prueba`.

Los criterios obligatorios del componente son:

1. Separar Login/SessionManager/BiometricHelper, ApiClient/LogicaFake, captura BLE/GPS, persistencia RouteManager y presentación. Mantener clases anidadas y adaptadores descritos.
2. Validar UUID/tipo/contador iBeacon; O₃ en ppb, temperatura con signo en centésimas y batería válida. No convertir ausencia en cero.
3. GPS de mediciones: edad hasta 10 s y precisión hasta 100 m; trazado: error hasta 25 m, oscilaciones y saltos no plausibles filtrados.
4. Separar colas por usuario/parque; confirmar guardada=true antes de retirar pendientes. Recorridos finalizados conservan segmentos, clave estable y puntos al sincronizar.
5. No transmitir huellas; proteger credenciales con AndroidKeyStore y caducidad; descartar respuestas de sesiones anteriores.

Si una entrada normativa falta, un tipo Registro/ValorJSON no puede concretarse desde su contrato dependiente, o dos firmas se contradicen, identifica la decisión exacta antes de implementar ese flujo. No rellenar huecos con una API inventada. No restablecer firmas obsoletas de Sprint 0 ni dar por implementadas las HU futuras del README.

## 2. /plan — Arquitectura y algoritmos

Presenta archivos destino, dependencias, modelo de datos, algoritmos de validación/cálculo, tratamiento de ausencia y errores, y mecanismo de concurrencia/persistencia. Distingue retorno inmediato, promesas y callbacks. Para estado mutable identifica propietario, hilo/ejecutor o transacción y cómo se evita mezclar sesiones. La propuesta debe preservar los tres apartados del diseño; cualquier cambio de contrato se propone primero en la especificación.

## 3. /tasks — Tareas trazables

1. Preparar tipos y puertos descritos, respetando visibilidades y dependencias.
2. Implementar cada clase o módulo del inventario siguiente, también sus auxiliares; no sustituirlos por una lista de stubs.
3. Cubrir flujo normal, errores, ausencia, límites y aislamiento del componente.
4. Conectar consumidores/productores usando los contratos adjuntos.
5. Ejecutar validación y revisar la matriz requisito/implementación/prueba.

## 4. /implement — Generación de archivos

Genera archivos completos dentro de la carpeta indicada. Para modificar código existente, conserva comportamiento ajeno al cambio y realiza el diff mínimo. No añadir métodos públicos no diseñados ni getters para acceder a miembros privados. Helpers privados mínimos, SOLID y separación de responsabilidades. Los tipos abstractos se traducen al lenguaje objetivo sin confundir unidad, nulabilidad o visibilidad.

Cada archivo propio conserva cabecera de responsabilidad/aportación y autoría; cada función con nombre documenta entrada, salida y descripción con diseño lógico entre líneas discontinuas. Conserva autorías históricas y licencias. No generar ni documentar como propias las clases internas de bibliotecas externas.

## 5. /verify — Comprobación

Ejecutar :app:testDebugUnitTest y :app:testReleaseUnitTest con la fixture local indicada en README. Compilar :app:assembleDebug, :app:assembleRelease y :app:assembleDebugAndroidTest. Instrumentación solo en un dispositivo autorizado y entorno aislado; separar resultados de BLE/GPS/cámara/biometría físicos.

Comprueba además correspondencia de todos los bloques del diseño con los archivos generados, enlaces y consumidores de contratos. No acceder a campos privados desde pruebas. No sustituir pruebas por capturas ni considerar compilación como prueba de hardware. Usa comandos reales del README; estas etiquetas /specify, /plan, /tasks, /implement y /verify son fases de trabajo, no comandos de terminal ni una dependencia obligatoria de Spec Kit.

## 6. Entrega y definición de terminado

Entrega la matriz de trazabilidad cerrada, archivos generados/modificados, decisiones de diseño y comandos con resultados. Distingue pasado, fallido, omitido y bloqueado. Señala cualquier contrato sin implementar; no afirmar cobertura completa si quedan stubs o pruebas no ejecutadas. El componente se termina cuando cumple sus criterios y las dependencias mantienen compatibilidad.

## Límites de ejecución

- No publicar, hacer commit/push/merge, desplegar, ejecutar escrituras en producción, crear copias de seguridad, iniciar emuladores, instalar en teléfonos ni flashear automáticamente.
- No editar agents ni introducir secretos o datos personales. La configuración privada se suministra por entorno.
- Autoría del equipo según AUTHORS.md; firmware conserva la atribución original de Jordi Bataller i Mascarell.

## Inventario de clases y módulos que deben generarse

- `MainActivity` — `src/android/app/src/main/java/com/example/ozora/senda/MainActivity.java` (54 operaciones propias).
- `SendaApplication` — `src/android/app/src/main/java/com/example/ozora/senda/SendaApplication.java` (1 operaciones propias).
- `AuthScreen` — `src/android/app/src/main/java/com/example/ozora/senda/auth/AuthScreen.java` (4 operaciones propias).
- `BiometricHelper` — `src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricHelper.java` (14 operaciones propias).
- `BiometricHelper.Resultado` — `src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricHelper.java` (2 operaciones propias).
- `BiometricSetupActivity` — `src/android/app/src/main/java/com/example/ozora/senda/auth/BiometricSetupActivity.java` (10 operaciones propias).
- `Login` — `src/android/app/src/main/java/com/example/ozora/senda/auth/Login.java` (12 operaciones propias).
- `RecoveryActivity` — `src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryActivity.java` (4 operaciones propias).
- `RecoveryToken` — `src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryToken.java` (2 operaciones propias).
- `RecoveryViewModel` — `src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java` (7 operaciones propias).
- `RecoveryViewModel.Step` — `src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java` (0 operaciones propias).
- `RecoveryViewModel.State` — `src/android/app/src/main/java/com/example/ozora/senda/auth/RecoveryViewModel.java` (1 operaciones propias).
- `ReglasContrasena` — `src/android/app/src/main/java/com/example/ozora/senda/auth/ReglasContrasena.java` (2 operaciones propias).
- `SessionManager` — `src/android/app/src/main/java/com/example/ozora/senda/auth/SessionManager.java` (8 operaciones propias).
- `BleScanner` — `src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleScanner.java` (7 operaciones propias).
- `BleScanner.Oyente` — `src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleScanner.java` (2 operaciones propias).
- `BleTestActivity` — `src/android/app/src/main/java/com/example/ozora/senda/bluetooth/BleTestActivity.java` (9 operaciones propias).
- `EstadoLlavero` — `src/android/app/src/main/java/com/example/ozora/senda/bluetooth/EstadoLlavero.java` (5 operaciones propias).
- `IBeaconParser` — `src/android/app/src/main/java/com/example/ozora/senda/bluetooth/IBeaconParser.java` (4 operaciones propias).
- `IBeaconParser.Resultado` — `src/android/app/src/main/java/com/example/ozora/senda/bluetooth/IBeaconParser.java` (8 operaciones propias).
- `CapturaLlaveroController` — `src/android/app/src/main/java/com/example/ozora/senda/integration/CapturaLlaveroController.java` (11 operaciones propias).
- `CapturaLlaveroController.Oyente` — `src/android/app/src/main/java/com/example/ozora/senda/integration/CapturaLlaveroController.java` (6 operaciones propias).
- `ControlContadores` — `src/android/app/src/main/java/com/example/ozora/senda/integration/ControlContadores.java` (2 operaciones propias).
- `ControlLecturasSinContador` — `src/android/app/src/main/java/com/example/ozora/senda/integration/ControlLecturasSinContador.java` (2 operaciones propias).
- `LlaveroFlowTestActivity` — `src/android/app/src/main/java/com/example/ozora/senda/integration/LlaveroFlowTestActivity.java` (11 operaciones propias).
- `MedicionSink` — `src/android/app/src/main/java/com/example/ozora/senda/integration/MedicionSink.java` (1 operaciones propias).
- `PreparadorMediciones` — `src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorMediciones.java` (3 operaciones propias).
- `PreparadorMediciones.Resultado` — `src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorMediciones.java` (3 operaciones propias).
- `PreparadorTemperaturas` — `src/android/app/src/main/java/com/example/ozora/senda/integration/PreparadorTemperaturas.java` (2 operaciones propias).
- `LocationTracker` — `src/android/app/src/main/java/com/example/ozora/senda/location/LocationTracker.java` (5 operaciones propias).
- `LocationTracker.Oyente` — `src/android/app/src/main/java/com/example/ozora/senda/location/LocationTracker.java` (2 operaciones propias).
- `Measurement` — `src/android/app/src/main/java/com/example/ozora/senda/model/Measurement.java` (3 operaciones propias).
- `MedicionAmbiental` — `src/android/app/src/main/java/com/example/ozora/senda/model/MedicionAmbiental.java` (3 operaciones propias).
- `MedicionTemperatura` — `src/android/app/src/main/java/com/example/ozora/senda/model/MedicionTemperatura.java` (1 operaciones propias).
- `Route` — `src/android/app/src/main/java/com/example/ozora/senda/model/Route.java` (1 operaciones propias).
- `RoutePoint` — `src/android/app/src/main/java/com/example/ozora/senda/model/RoutePoint.java` (1 operaciones propias).
- `Worker` — `src/android/app/src/main/java/com/example/ozora/senda/model/Worker.java` (1 operaciones propias).
- `ApiClient` — `src/android/app/src/main/java/com/example/ozora/senda/network/ApiClient.java` (5 operaciones propias).
- `ApiClient.Error` — `src/android/app/src/main/java/com/example/ozora/senda/network/ApiClient.java` (1 operaciones propias).
- `LogicaFake` — `src/android/app/src/main/java/com/example/ozora/senda/network/LogicaFake.java` (20 operaciones propias).
- `MeasurementSync` — `src/android/app/src/main/java/com/example/ozora/senda/network/MeasurementSync.java` (11 operaciones propias).
- `MeasurementSync.Recuento` — `src/android/app/src/main/java/com/example/ozora/senda/network/MeasurementSync.java` (0 operaciones propias).
- `RouteSync` — `src/android/app/src/main/java/com/example/ozora/senda/network/RouteSync.java` (2 operaciones propias).
- `QrLlaveroParser` — `src/android/app/src/main/java/com/example/ozora/senda/qr/QrLlaveroParser.java` (2 operaciones propias).
- `QrScannerActivity` — `src/android/app/src/main/java/com/example/ozora/senda/qr/QrScannerActivity.java` (12 operaciones propias).
- `QrTestActivity` — `src/android/app/src/main/java/com/example/ozora/senda/qr/QrTestActivity.java` (3 operaciones propias).
- `RouteActivity` — `src/android/app/src/main/java/com/example/ozora/senda/routes/RouteActivity.java` (11 operaciones propias).
- `RouteManager` — `src/android/app/src/main/java/com/example/ozora/senda/routes/RouteManager.java` (29 operaciones propias).
- `RouteManager.LecturaServidor` — `src/android/app/src/main/java/com/example/ozora/senda/routes/RouteManager.java` (2 operaciones propias).
- `RoutePeriod` — `src/android/app/src/main/java/com/example/ozora/senda/routes/RoutePeriod.java` (1 operaciones propias).
- `RutaService` — `src/android/app/src/main/java/com/example/ozora/senda/routes/RutaService.java` (13 operaciones propias).
- `EnvironmentalAssessment` — `src/android/app/src/main/java/com/example/ozora/senda/statistics/EnvironmentalAssessment.java` (1 operaciones propias).
- `StatisticsCalculator` — `src/android/app/src/main/java/com/example/ozora/senda/statistics/StatisticsCalculator.java` (1 operaciones propias).
- `AccountActivity` — `src/android/app/src/main/java/com/example/ozora/senda/ui/AccountActivity.java` (15 operaciones propias).
- `AsistenteActivity` — `src/android/app/src/main/java/com/example/ozora/senda/ui/AsistenteActivity.java` (10 operaciones propias).
- `BarChartView` — `src/android/app/src/main/java/com/example/ozora/senda/ui/BarChartView.java` (3 operaciones propias).
- `CalidadAire` — `src/android/app/src/main/java/com/example/ozora/senda/ui/CalidadAire.java` (4 operaciones propias).
- `FieldScreen` — `src/android/app/src/main/java/com/example/ozora/senda/ui/FieldScreen.java` (14 operaciones propias).
- `HistoryScreen` — `src/android/app/src/main/java/com/example/ozora/senda/ui/HistoryScreen.java` (12 operaciones propias).
- `HistoryScreen.Reading` — `src/android/app/src/main/java/com/example/ozora/senda/ui/HistoryScreen.java` (1 operaciones propias).
- `HomeMapController` — `src/android/app/src/main/java/com/example/ozora/senda/ui/HomeMapController.java` (22 operaciones propias).
- `KeyringScreen` — `src/android/app/src/main/java/com/example/ozora/senda/ui/KeyringScreen.java` (5 operaciones propias).
- `KeyringStatus` — `src/android/app/src/main/java/com/example/ozora/senda/ui/KeyringStatus.java` (2 operaciones propias).
- `LineChartView` — `src/android/app/src/main/java/com/example/ozora/senda/ui/LineChartView.java` (4 operaciones propias).
- `PermissionsActivity` — `src/android/app/src/main/java/com/example/ozora/senda/ui/PermissionsActivity.java` (10 operaciones propias).
- `RouteCardView` — `src/android/app/src/main/java/com/example/ozora/senda/ui/RouteCardView.java` (7 operaciones propias).
- `RouteMap` — `src/android/app/src/main/java/com/example/ozora/senda/ui/RouteMap.java` (8 operaciones propias).
- `RoutePreviewView` — `src/android/app/src/main/java/com/example/ozora/senda/ui/RoutePreviewView.java` (4 operaciones propias).
- `RouteScreen` — `src/android/app/src/main/java/com/example/ozora/senda/ui/RouteScreen.java` (7 operaciones propias).
- `SummaryActivity` — `src/android/app/src/main/java/com/example/ozora/senda/ui/SummaryActivity.java` (16 operaciones propias).
- `WelcomeActivity` — `src/android/app/src/main/java/com/example/ozora/senda/ui/WelcomeActivity.java` (8 operaciones propias).
- `WelcomeActivity.Intro` — `src/android/app/src/main/java/com/example/ozora/senda/ui/WelcomeActivity.java` (2 operaciones propias).
- `AccessScreensTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/AccessScreensTest.java` (3 operaciones propias).
- `AccountScreensTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/AccountScreensTest.java` (6 operaciones propias).
- `ColaMedicionesTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/ColaMedicionesTest.java` (1 operaciones propias).
- `ExampleInstrumentedTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/ExampleInstrumentedTest.java` (1 operaciones propias).
- `FinalScreensTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/FinalScreensTest.java` (9 operaciones propias).
- `HomeMapScreensTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/HomeMapScreensTest.java` (4 operaciones propias).
- `PreparadorMedicionesTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/PreparadorMedicionesTest.java` (1 operaciones propias).
- `PreparadorTemperaturasTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/PreparadorTemperaturasTest.java` (4 operaciones propias).
- `RecorridoTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/RecorridoTest.java` (2 operaciones propias).
- `RouteScreensTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/RouteScreensTest.java` (1 operaciones propias).
- `RoutesScreenTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/RoutesScreenTest.java` (4 operaciones propias).
- `TemperatureQueueTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/TemperatureQueueTest.java` (2 operaciones propias).
- `AccessFlowsTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/auth/AccessFlowsTest.java` (4 operaciones propias).
- `SessionPersistenceTest` — `src/android/app/src/androidTest/java/com/example/ozora/senda/auth/SessionPersistenceTest.java` (1 operaciones propias).
- `ExampleUnitTest` — `src/android/app/src/test/java/com/example/ozora/senda/ExampleUnitTest.java` (1 operaciones propias).
- `RecoveryTokenTest` — `src/android/app/src/test/java/com/example/ozora/senda/auth/RecoveryTokenTest.java` (4 operaciones propias).
- `SessionManagerTest` — `src/android/app/src/test/java/com/example/ozora/senda/auth/SessionManagerTest.java` (4 operaciones propias).
- `IBeaconParserTest` — `src/android/app/src/test/java/com/example/ozora/senda/bluetooth/IBeaconParserTest.java` (4 operaciones propias).
- `TelemetriaTest` — `src/android/app/src/test/java/com/example/ozora/senda/bluetooth/TelemetriaTest.java` (5 operaciones propias).
- `ControlContadoresTest` — `src/android/app/src/test/java/com/example/ozora/senda/integration/ControlContadoresTest.java` (3 operaciones propias).
- `ControlLecturasSinContadorTest` — `src/android/app/src/test/java/com/example/ozora/senda/integration/ControlLecturasSinContadorTest.java` (2 operaciones propias).
- `MedicionAmbientalTest` — `src/android/app/src/test/java/com/example/ozora/senda/model/MedicionAmbientalTest.java` (1 operaciones propias).
- `ApiContractTest` — `src/android/app/src/test/java/com/example/ozora/senda/network/ApiContractTest.java` (3 operaciones propias).
- `LogicaFakePayloadTest` — `src/android/app/src/test/java/com/example/ozora/senda/network/LogicaFakePayloadTest.java` (5 operaciones propias).
- `LogicaFakeTest` — `src/android/app/src/test/java/com/example/ozora/senda/network/LogicaFakeTest.java` (11 operaciones propias).
- `RecoveryContractTest` — `src/android/app/src/test/java/com/example/ozora/senda/network/RecoveryContractTest.java` (2 operaciones propias).
- `QrLlaveroParserTest` — `src/android/app/src/test/java/com/example/ozora/senda/qr/QrLlaveroParserTest.java` (2 operaciones propias).
- `RoutePeriodTest` — `src/android/app/src/test/java/com/example/ozora/senda/routes/RoutePeriodTest.java` (3 operaciones propias).
- `KeyringStatusTest` — `src/android/app/src/test/java/com/example/ozora/senda/ui/KeyringStatusTest.java` (2 operaciones propias).
