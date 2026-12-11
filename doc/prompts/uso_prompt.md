# Cómo usar los prompts SDD de SENDA

El diseño versionado es la fuente de verdad; los prompts lo convierten en una tarea verificable. Se busca equivalencia funcional con SENDA, no reproducir byte a byte un resultado no determinista de IA.

1. Abre un único chat de implementación con acceso al repositorio. Entrega los diseños, las referencias del profesor, el contrato de la API y los recursos visuales que ya contiene el proyecto. No entregues local.php, contraseñas, sesiones ni datos personales.
2. Lee y aprueba los diseños antes de generar código. Las tres fases /specify, /plan y /tasks deben dejar criterios y decisiones visibles. No son comandos mágicos: son apartados de trabajo del prompt.
3. Envía un prompt completo cada vez en este orden: database → config → business_logic → communication → frontend_business_logic → web → microprocesador → android → tools → tests → agente. Cada prompt define un solo componente y consulta los contratos de los anteriores. Android y firmware comparten el protocolo BLE; contrastarlos antes de dar por cerrada su integración.
4. Revisa el plan. Una vez aceptado, pide completar /implement con código, pruebas y documentación. No aceptar funciones públicas nuevas o cambios de esquema sin volver a la especificación.
5. Ejecuta la validación indicada. Si falta hardware o un servicio de pruebas, conservar el caso como pendiente y continuar con las comprobaciones independientes. Un APK compilado no prueba BLE, biometría o GPS.
6. Para una modificación, actualiza primero el diseño afectado y sus criterios. Reenvía su prompt indicando el cambio de alcance; luego ejecuta las pruebas de los consumidores del contrato.
7. Revisa el diff y realiza manualmente los commits del equipo. Estos prompts no autorizan publicaciones, cambios de producción, flasheo ni instalación en teléfonos.

## Estructura esperada

Un xxx_prompt.md por cada carpeta de primer nivel de src y un xxx_design.md del mismo nombre en doc. agents permanece reservado para los agentes futuros. La documentación anterior y las fuentes docentes se conservan en doc/materiales, separadas de la especificación vigente.

## Decisiones vigentes del Sprint 3

Se usa AUTHORS.md por indicación del equipo aunque el agente docente mencione author.md. Los datos ficticios solo se seleccionan explícitamente en el firmware. No hay un acceso demo en producción. La simulación de datos del sensor no equivale a una simulación de las respuestas del servidor.

## Paquete de entrada y trazabilidad

Cada entrega a la IA contiene el `xxx_prompt.md`, el `xxx_design.md` completo y los diseños dependientes enlazados. El prompt describe el proceso; el diseño contiene las clases y módulos con sus entradas, resultados, estado y reglas. Las secciones obligatorias del diseño son **Diseño del Componente**, **Aclaraciones del Diseño** y **Reglas Generales**. Los tres apartados son globales al documento. Cada clase se presenta con su título, enlace de implementación y diagrama vertical: atributos junto a la barra, entradas a la izquierda, resultados debajo con `<--` y auxiliares privados resumidos junto a la barra. No añadir referencias a números de línea ni repetir los tres apartados en cada clase.

Las fases son /specify → /plan → /tasks → /implement → /verify → entrega. No requieren instalar una herramienta determinada: son instrucciones reproducibles del flujo SDD. Antes de generar código, producir una matriz requisito → clase/operación → criterio → prueba; al entregar, indicar su resultado. Las clases de pruebas se generan como pruebas, y las carpetas declarativas (database/config) no reciben clases ficticias.

Formato basado en los [diseños de Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc), contrastado con los [diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc) y actualizado a los archivos actuales. Las dependencias minificadas no se reinterpretan como clases propias.
