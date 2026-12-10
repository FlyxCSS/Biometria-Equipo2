# Diseño de android

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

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

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Unidades de implementación

| Paquete | Archivos propios |
|---|---|
| aplicación | `MainActivity.java`, `SendaApplication.java` |
| auth | `AuthScreen.java`, `BiometricHelper.java`, `BiometricSetupActivity.java`, `Login.java`, `RecoveryActivity.java`, `RecoveryToken.java`, `RecoveryViewModel.java`, `ReglasContrasena.java`, `SessionManager.java` |
| bluetooth | `BleScanner.java`, `BleTestActivity.java`, `EstadoLlavero.java`, `IBeaconParser.java` |
| integration | `CapturaLlaveroController.java`, `ControlContadores.java`, `ControlLecturasSinContador.java`, `LlaveroFlowTestActivity.java`, `MedicionSink.java`, `PreparadorMediciones.java`, `PreparadorTemperaturas.java` |
| location | `LocationTracker.java` |
| model | `Measurement.java`, `MedicionAmbiental.java`, `MedicionTemperatura.java`, `Route.java`, `RoutePoint.java`, `Worker.java` |
| network | `ApiClient.java`, `LogicaFake.java`, `MeasurementSync.java`, `RouteSync.java` |
| qr | `QrLlaveroParser.java`, `QrScannerActivity.java`, `QrTestActivity.java` |
| routes | `RouteActivity.java`, `RouteManager.java`, `RoutePeriod.java`, `RutaService.java` |
| statistics | `EnvironmentalAssessment.java`, `StatisticsCalculator.java` |
| ui | `AccountActivity.java`, `AsistenteActivity.java`, `BarChartView.java`, `CalidadAire.java`, `FieldScreen.java`, `HistoryScreen.java`, `HomeMapController.java`, `KeyringScreen.java`, `KeyringStatus.java`, `LineChartView.java`, `PermissionsActivity.java`, `RouteCardView.java`, `RouteMap.java`, `RoutePreviewView.java`, `RouteScreen.java`, `SummaryActivity.java`, `WelcomeActivity.java` |

## Referencias de implementación

- [Código del componente](../src/android/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/android_prompt.md).
