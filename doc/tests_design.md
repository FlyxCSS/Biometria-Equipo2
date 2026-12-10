# Diseño de tests

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

Las suites PHP se organizan por responsabilidad; casos/ conserva escenarios breves y apoyo/ ejecutor, fixtures, SQLite, HTTP y detección de entorno. ejecutar-tests.php lanza procesos separados y propaga fallos. Los ejemplos JSON/HTTP son recursos manuales, no suites ejecutadas automáticamente.

**Sin servidores:** validaciones-test.php; logica-negocio-test.php (SQLite); correo-test.php (plantillas y SMTP de prueba, sin envío real); web-test.php (Node para proxy y mapa). ejecutar-tests.php agrupa validaciones, lógica en memoria y correo. **Con MySQL local:** administración, organización, jefe-parque, paneles y soporte. --http en administración y recorrido-integracion-test.php necesitan también servidor PHP. --integracion --web ejecuta las diez suites del agregador.

**Aislamiento:** conexión localhost, base cuyo nombre termina en _test, mail_transport=file y URL HTTP local. Los fixtures se conservan para inspección; algunas operaciones de borrado eliminan únicamente sus propios datos de prueba. No se ejecutan escenarios contra producción. SENDA_CONFIG y PHPRC explícitos tienen prioridad sobre la detección del entorno preparado.

**Regresiones:** correlativo global y ampliación de cupos sin duplicados; inventario frente a vinculados; aislamiento por parque/organización; vínculo 1:1 y liberación; sesión y revocación; lectura duplicada/conflictiva; GPS/unidad/fecha; recuperación y correo de un uso; consultas privadas; rutas idempotentes; borrado físico de organización y cuentas. Un test de correo local no acredita entrega a un buzón externo.

**Android:** src/test contiene pruebas JVM Debug y Release; src/androidTest pruebas instrumentadas que necesitan un móvil y fixtures autorizados. assembleDebugAndroidTest solo compila el APK. El fixture de contrato HTTP se prepara explícitamente con preparar-android.php y la propiedad indicada por su ayuda; no se presupone que una compilación lo haya ejecutado.

**Resultados:** salida 0 todo correcto, 1 fallo, 2 escenarios omitidos. Un escenario agrupa varias comprobaciones; no sumar como equivalentes las suites y las aserciones. Los comandos completos y requisitos se mantienen en README.md para evitar dos guías divergentes. Evidencias y límites de la revisión actual están en materiales/informes/revision-sprint-3.md.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Referencias de implementación

- [Código del componente](../src/tests/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/tests_prompt.md).
