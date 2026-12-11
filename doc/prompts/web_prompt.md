# Prompt para generar web mediante Spec Driven Development

## Rol y objetivo

Actúa como desarrollador del componente `web` de SENDA. Genera o actualiza `src/web/` siguiendo la especificación adjunta `doc/web_design.md`. Alcance: páginas públicas, acceso y paneles por rol, módulos de UI y recursos de marca. El diseño es la fuente de verdad: este prompt organiza su implementación, no reemplaza sus contratos.

## Entradas que se entregan junto a este prompt

- [Diseño del componente](../web_design.md), completo: Diseño del Componente, Aclaraciones del Diseño y Reglas Generales, incluidos los bloques de todas las clases y módulos.
- [Plantilla y notación docente](../materiales/referencias/plantilla-sdd.md).
- [README](../../README.md), para alcance Sprint 3, adelantos Sprint 4 y comandos de validación.
- Código y pruebas existentes si se trata de una modificación; recursos visuales y dependencias versionadas necesarios. Si se genera desde una carpeta vacía, los diseños de las dependencias deben acompañar al principal.
- No se adjuntan local.php, contraseñas, sesiones, datos personales ni claves de proveedor.

## 1. /specify — Contratos y aceptación

Antes de escribir código, interpreta cada diagrama vertical del diseño: estado junto a la barra, entradas a la izquierda, resultado debajo con `<--`, operaciones estáticas con `--x` y auxiliares privados resumidos. No convertir la especificación en un listado de líneas del código ni expandir los auxiliares para simular una API pública. Extrae cada clase/módulo, operación, visibilidad, entrada, salida, efecto y error. Conserva sobrecargas, interfaces y relaciones. Expón una matriz `requisito → clase/operación → criterio observable → prueba`.

Los criterios obligatorios del componente son:

1. Conservar sidebar/superficie estables, desplazamiento interior, esquinas redondeadas, separaciones e inputs uniformes y búsquedas amplias.
2. Organizaciones muestran estado de cuenta y acciones a la derecha; parques distinguen cupo e inventario vinculado.
3. Consultas: crear en modal, lista izquierda, chat derecho; mensaje propio por id_autor a la derecha. Pendiente naranja, respondida amarilla, resuelta verde; texto sin HTML inyectado.
4. Jefe: estadísticas de su único parque sin filtro redundante, detalle de ruta y volver, vincular/liberar en cada fila. Vinculado azul, disponible verde, inactivo rojo.
5. Mapa con atribución/unidad/leyenda, suavizado local y pantalla completa; mantener asistente accesible por encima de capas. PDF rojo y Excel verde.
6. Mantener rutas permitidas en index.php; las páginas no conceden autorización por sí mismas.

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

Ejecutar suites web y HTTP de README. Revisar visualmente paneles y acceso con datos de prueba, estados vacío/cargando/error, scroll, mapas y pantallas estrechas. No afirmar revisión visual por pasar tests de cálculo.

Comprueba además correspondencia de todos los bloques del diseño con los archivos generados, enlaces y consumidores de contratos. No acceder a campos privados desde pruebas. No sustituir pruebas por capturas ni considerar compilación como prueba de hardware. Usa comandos reales del README; estas etiquetas /specify, /plan, /tasks, /implement y /verify son fases de trabajo, no comandos de terminal ni una dependencia obligatoria de Spec Kit.

## 6. Entrega y definición de terminado

Entrega la matriz de trazabilidad cerrada, archivos generados/modificados, decisiones de diseño y comandos con resultados. Distingue pasado, fallido, omitido y bloqueado. Señala cualquier contrato sin implementar; no afirmar cobertura completa si quedan stubs o pruebas no ejecutadas. El componente se termina cuando cumple sus criterios y las dependencias mantienen compatibilidad.

## Límites de ejecución

- No publicar, hacer commit/push/merge, desplegar, ejecutar escrituras en producción, crear copias de seguridad, iniciar emuladores, instalar en teléfonos ni flashear automáticamente.
- No editar agents ni introducir secretos o datos personales. La configuración privada se suministra por entorno.
- Autoría del equipo según AUTHORS.md; firmware conserva la atribución original de Jordi Bataller i Mascarell.

## Inventario de clases y módulos que deben generarse

- `acceso` — `src/web/acceso/acceso.js` (6 operaciones propias).
- `index` — `src/web/index.php` (0 operaciones propias).
- `inicio` — `src/web/panel/admin/inicio.js` (4 operaciones propias).
- `llaveros` — `src/web/panel/admin/llaveros/llaveros.js` (6 operaciones propias).
- `organizaciones` — `src/web/panel/admin/organizaciones/organizaciones.js` (2 operaciones propias).
- `panel` — `src/web/panel/admin/panel.php` (0 operaciones propias).
- `asistente` — `src/web/panel/compartido/asistente/asistente.js` (6 operaciones propias).
- `cabecera` — `src/web/panel/compartido/cabecera.php` (0 operaciones propias).
- `comun` — `src/web/panel/compartido/comun.js` (15 operaciones propias).
- `EstadisticasPanel` — `src/web/panel/compartido/estadisticas.js` (3 operaciones propias).
- `estadisticas` — `src/web/panel/compartido/estadisticas.js` (6 operaciones propias).
- `exportaciones` — `src/web/panel/compartido/exportaciones.js` (6 operaciones propias).
- `mapa` — `src/web/panel/compartido/mediciones/mapa.php` (0 operaciones propias).
- `MapaMediciones` — `src/web/panel/compartido/mediciones/mediciones.js` (6 operaciones propias).
- `mediciones` — `src/web/panel/compartido/mediciones/mediciones.js` (8 operaciones propias).
- `sesion` — `src/web/panel/compartido/navegacion/sesion.js` (12 operaciones propias).
- `sidebar` — `src/web/panel/compartido/navegacion/sidebar.php` (0 operaciones propias).
- `soporte` — `src/web/panel/compartido/soporte/soporte.js` (7 operaciones propias).
- `inicio` — `src/web/panel/jefe-parque/inicio.js` (7 operaciones propias).
- `llaveros` — `src/web/panel/jefe-parque/llaveros/llaveros.js` (5 operaciones propias).
- `mediciones` — `src/web/panel/jefe-parque/mediciones/mediciones.js` (7 operaciones propias).
- `panel` — `src/web/panel/jefe-parque/panel.php` (0 operaciones propias).
- `rutas` — `src/web/panel/jefe-parque/rutas/rutas.js` (4 operaciones propias).
- `trabajadores` — `src/web/panel/jefe-parque/trabajadores/trabajadores.js` (5 operaciones propias).
- `inicio` — `src/web/panel/organizacion/inicio.js` (5 operaciones propias).
- `comparacion` — `src/web/panel/organizacion/mediciones/comparacion.js` (5 operaciones propias).
- `panel` — `src/web/panel/organizacion/panel.php` (0 operaciones propias).
- `contacto` — `src/web/publica/contacto.js` (3 operaciones propias).
- `producto` — `src/web/publica/producto.js` (3 operaciones propias).
- `publica` — `src/web/publica/publica.js` (1 operaciones propias).
- `VisorLlavero` — `src/web/publica/visor-3d.js` (11 operaciones propias).
- `visor-3d` — `src/web/publica/visor-3d.js` (12 operaciones propias).
