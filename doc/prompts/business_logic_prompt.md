# Prompt para generar business_logic mediante Spec Driven Development

## Rol y objetivo

Actúa como desarrollador del componente `business_logic` de SENDA. Genera o actualiza `src/business_logic/` siguiendo la especificación adjunta `doc/business_logic_design.md`. Alcance: reglas de dominio PHP, autorización, persistencia, correo y consultas. El diseño es la fuente de verdad: este prompt organiza su implementación, no reemplaza sus contratos.

## Entradas que se entregan junto a este prompt

- [Diseño del componente](../business_logic_design.md), completo: Diseño del Componente, Aclaraciones del Diseño y Reglas Generales, incluidos los bloques de todas las clases y módulos.
- [Plantilla y notación docente](../materiales/referencias/plantilla-sdd.md).
- [README](../../README.md), para alcance Sprint 3, adelantos Sprint 4 y comandos de validación.
- Código y pruebas existentes si se trata de una modificación; recursos visuales y dependencias versionadas necesarios. Si se genera desde una carpeta vacía, los diseños de las dependencias deben acompañar al principal.
- No se adjuntan local.php, contraseñas, sesiones, datos personales ni claves de proveedor.

## 1. /specify — Contratos y aceptación

Antes de escribir código, interpreta cada diagrama vertical del diseño: estado junto a la barra, entradas a la izquierda, resultado debajo con `<--`, operaciones estáticas con `--x` y auxiliares privados resumidos. No convertir la especificación en un listado de líneas del código ni expandir los auxiliares para simular una API pública. Extrae cada clase/módulo, operación, visibilidad, entrada, salida, efecto y error. Conserva sobrecargas, interfaces y relaciones. Expón una matriz `requisito → clase/operación → criterio observable → prueba`.

Los criterios obligatorios del componente son:

1. Aplicar roles y ámbito de organización/parque desde la identidad del servidor.
2. Respetar packs 10/25/50 y suma de cupos. Conservar llaveros existentes; generar solo déficit usando correlativo S-numérico global, ignorando simulados, con bloqueo/transacción.
3. Diferenciar inventario físico y vinculados; vínculo trabajador/llavero 1:1 del mismo parque. Liberar conserva histórico.
4. Activo/inactivo pertenece a USUARIOS. Eliminar organización es borrado físico transaccional de dependencias; desactivar responsables conserva la organización.
5. Encolar alta, recuperación y respuesta a consulta sin enviar contraseñas en claro; consumir enlaces una sola vez. Respuesta uniforme a recuperación.
6. Preservar idempotencia de mediciones y recorridos, GPS obligatorio y unidades. El asistente solo ejecuta herramientas autorizadas de lectura.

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

Ejecutar las suites PHP de validaciones, dominio, correo, paneles, consultas e integración con el comando --integracion --web de README, exclusivamente en base *_test local y correo file.

Comprueba además correspondencia de todos los bloques del diseño con los archivos generados, enlaces y consumidores de contratos. No acceder a campos privados desde pruebas. No sustituir pruebas por capturas ni considerar compilación como prueba de hardware. Usa comandos reales del README; estas etiquetas /specify, /plan, /tasks, /implement y /verify son fases de trabajo, no comandos de terminal ni una dependencia obligatoria de Spec Kit.

## 6. Entrega y definición de terminado

Entrega la matriz de trazabilidad cerrada, archivos generados/modificados, decisiones de diseño y comandos con resultados. Distingue pasado, fallido, omitido y bloqueado. Señala cualquier contrato sin implementar; no afirmar cobertura completa si quedan stubs o pruebas no ejecutadas. El componente se termina cuando cumple sus criterios y las dependencias mantienen compatibilidad.

## Límites de ejecución

- No publicar, hacer commit/push/merge, desplegar, ejecutar escrituras en producción, crear copias de seguridad, iniciar emuladores, instalar en teléfonos ni flashear automáticamente.
- No editar agents ni introducir secretos o datos personales. La configuración privada se suministra por entorno.
- Autoría del equipo según AUTHORS.md; firmware conserva la atribución original de Jordi Bataller i Mascarell.

## Inventario de clases y módulos que deben generarse

- `ErrorDominio` — `src/business_logic/Apoyo.php` (1 operaciones propias).
- `Apoyo` — `src/business_logic/Apoyo.php` (8 operaciones propias).
- `Asistente` — `src/business_logic/Asistente.php` (25 operaciones propias).
- `ErrorSmtp` — `src/business_logic/ClienteSmtp.php` (0 operaciones propias).
- `ClienteSmtp` — `src/business_logic/ClienteSmtp.php` (9 operaciones propias).
- `Correo` — `src/business_logic/Correo.php` (3 operaciones propias).
- `GestionPaneles` — `src/business_logic/GestionPaneles.php` (12 operaciones propias).
- `LogicaNegocio` — `src/business_logic/LogicaNegocio.php` (57 operaciones propias).
- `Recorridos` — `src/business_logic/Recorridos.php` (6 operaciones propias).
