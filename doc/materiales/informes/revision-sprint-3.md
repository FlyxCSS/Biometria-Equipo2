# Revisión documental y pruebas · Sprint 3

Fecha: 10/12/2026. Alcance: README, diseños, prompts, cabeceras y contratos de operaciones propias. Se conserva el comportamiento ejecutable y no se realizan cambios de cuenta, borrados ni ensayos de correo en producción para comprobar documentación.

## Documentación y organización

- README presenta HU-01/02/03/04/05/07/10/11 y packs del Sprint 3; HU-06/08/12/13 se identifican como adelantos del Sprint 4.
- Se explican las correcciones HU-09/14–22 y la decisión de enviar un enlace de activación en vez de contraseña en claro.
- Once carpetas de primer nivel de src tienen once diseños correspondientes y su prompt. Se añade agente_design.md y agente_prompt.md.
- La primera capa de doc contiene únicamente *_design.md, materiales y prompts. El informe de mapa del 07/12 se mueve a materiales/informes sin borrarlo.
- Se reemplazan inventarios de Leaflet y reglas antiguas de baja lógica o generación del pack completo por las reglas actuales. La copia de Leaflet conserva su licencia; se retira la documentación de equipo que se había insertado como si fuese código propio.
- revision_sprint_3_prompt.md conserva el alcance de esta revisión. Los diseños describen clases y responsabilidades propias, no bibliotecas ni binarios.

## Comentarios y contratos

Se revisan cabeceras de Java, pruebas Android, recursos XML, configuración Gradle, web, backend, utilidades y agente. Las aportaciones se describen como integración del equipo y se conserva la atribución original del firmware. Las funciones propias incluyen Entrada, Salida y Descripción concretas; se retiran descripciones repetidas que copiaban la responsabilidad del archivo. La auditoría de declaraciones y enlaces está en revision-funciones.md.

Comparación sintáctica contra la revisión de partida: cero cambios ejecutables y cero errores sintácticos nuevos. Los XML propios se interpretan correctamente. No hay diseños o prompts faltantes, archivos ajenos en la raíz de doc ni enlaces locales rotos en README/diseños/prompts.

## Pruebas PHP y web

Comando: `php src/tests/ejecutar-tests.php --integracion --web`.

Resultado: diez suites correctas, cero fallidas y cero omitidas. Integración REST/MySQL: 396 comprobaciones correctas en 17 escenarios. Incluye SMTP de prueba, enlaces de correo, roles, recuperación, lectura tipada, GPS, inventario, vinculados, consultas, rutas y borrado con fixtures locales. No se envían correos a usuarios reales. Los comandos del README se contrastan con sus ejecutores; se documenta la fixture necesaria del contrato Android y su regeneración.

## Pruebas Android

Se prepara `.local/android-contract.json` con `preparar-android.php`, configuración MySQL local *_test y buzón file. No se publica la fixture ni sus credenciales ficticias. Se usa SENDA_CONTRACT_FIXTURE para evitar que ApiContractTest omita el caso HTTP.

Comandos: `:app:testDebugUnitTest :app:testReleaseUnitTest :app:assembleDebug :app:assembleRelease :app:assembleDebugAndroidTest --rerun-tasks`.

Resultado: Debug 42 tests, 0 fallos, 0 errores, 0 omitidos. Release 42 tests, 0 fallos, 0 errores, 0 omitidos. APKs Debug, Release y de instrumentación compilados. Release sigue sin firma de distribución propia. Gradle advierte de funcionalidades obsoletas de cara a Gradle 9; no impiden la compilación actual.

La instrumentación no se ejecuta: `adb devices` no muestra un teléfono conectado. No se inicia emulador. Varias pruebas instrumentadas requieren además una app/base local aislada y modifican preferencias y fixtures; no se ejecutan sobre los recorridos reales del usuario. BLE, GPS, cámara, huella y resistencia de carcasa necesitan ensayos físicos.

## Firmware y agente

Firmware: Arduino CLI del IDE, `compile --fqbn adafruit:nrf52:sparkfunnrf52840mini src/microprocesador`. Compilación correcta: 100708 bytes de programa y 15436 bytes de memoria global. No se flashea la placa ni se recalibra el sensor.

Agente: `node src/agente/skills/probar.js`, primero sin token y después con sesión ficticia del backend local mediante SENDA_API y SENDA_TOKEN en memoria. Correctos protocolo, catálogo, consultas ambientales externas, validación de argumentos, error de herramienta inexistente, rechazo sin sesión, sesión propia e historial del trabajador. Se cierra la sesión de prueba al terminar. No se valida con esta prueba la generación del proveedor de IA con una clave real ni la búsqueda que aporte otro cliente.

## Límites de la conclusión

Las suites disponibles y la compilación pasan en el entorno indicado. No se afirma que la instrumentación o las pruebas físicas se hayan ejecutado, que exista renovación automática de suscripciones, que la clasificación de aire sea oficial o que el correo llegue a un buzón externo. No se realiza commit ni push.
