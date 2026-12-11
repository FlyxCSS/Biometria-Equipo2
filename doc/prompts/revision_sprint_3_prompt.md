# Prompt de revisión documental · Sprint 3

## Objetivo y entradas

Revisa README.md, un doc/<componente>_design.md y su prompt por cada carpeta de primer nivel de src. Separa HU-01/02/03/04/05/07/10/11 y packs del Sprint 3 de adelantos HU-06/08/12/13 del Sprint 4. Contrasta las correcciones HU-09/14..22 con el código, sin convertir notas iniciales o ensayos físicos pendientes en funciones terminadas.

## /specify — Criterios de aceptación

Cada diseño incluye Diseño del Componente, Aclaraciones del Diseño y Reglas Generales. Cada clase propia y anidada tiene un diagrama vertical con estado, entradas y resultados; los auxiliares privados se indican junto a la barra. No añadir números de línea ni comentarios operación por operación fuera del diagrama. No incluir funciones minificadas de terceros como clases propias.

Conserva el formato de cabeceras y comenta cada operación propia con entrada, salida y propósito concreto. Excluye dependencias, recursos binarios y código generado. Comprueba por análisis sintáctico que una revisión de comentarios no altera expresiones ejecutables. Mantén informes en doc/materiales/informes y evidencia en su carpeta; en la raíz de doc solo diseños y materiales/prompts.

## /plan y /tasks — Revisión trazable

Inventaría clases y módulos por carpeta; contrasta atributos, firmas y reglas con el código. Prepara una matriz archivo → clase → operación → diseño → prompt y revisa sus omisiones antes de editar. Los prompts de generación deben incluir objetivo, entradas adjuntas, /specify, /plan, /tasks, /implement, /verify y definición de terminado.

## /implement y /verify — Cambios y comprobación

Verifica los comandos del README con PHP/Node/MySQL locales y Gradle Debug/Release. Diferencia prueba JVM, APK compilado, instrumentación ejecutada y ensayo físico. Registra resultados y bloqueos reales en doc/materiales/informes/revision-sprint-3.md. No inventes resultados ni secretos, no hagas commit/push y no ejecutes migraciones destructivas o mensajes reales para comprobar documentación.

## Entrega

Resume cambios documentales, cobertura y enlaces, y separa pruebas ya verificadas de las ejecutadas en esta revisión. No repetir pruebas de ejecución sin cambios funcionales que lo justifiquen. Informa cualquier clase o contrato pendiente, sin afirmar cobertura completa si hay omisiones.
