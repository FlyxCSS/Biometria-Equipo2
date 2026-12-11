# Prompt para generar tests mediante Spec Driven Development

## Rol y objetivo

Actúa como desarrollador del componente `tests` de SENDA. Genera o actualiza `src/tests/` siguiendo la especificación adjunta `doc/tests_design.md`. Alcance: suites, aserciones, runners y fixtures del proyecto. El diseño es la fuente de verdad: este prompt organiza su implementación, no reemplaza sus contratos.

## Entradas que se entregan junto a este prompt

- [Diseño del componente](../tests_design.md), completo: Diseño del Componente, Aclaraciones del Diseño y Reglas Generales, incluidos los bloques de todas las clases y módulos.
- [Plantilla y notación docente](../materiales/referencias/plantilla-sdd.md).
- [README](../../README.md), para alcance Sprint 3, adelantos Sprint 4 y comandos de validación.
- Código y pruebas existentes si se trata de una modificación; recursos visuales y dependencias versionadas necesarios. Si se genera desde una carpeta vacía, los diseños de las dependencias deben acompañar al principal.
- No se adjuntan local.php, contraseñas, sesiones, datos personales ni claves de proveedor.

## 1. /specify — Contratos y aceptación

Antes de escribir código, interpreta cada diagrama vertical del diseño: estado junto a la barra, entradas a la izquierda, resultado debajo con `<--`, operaciones estáticas con `--x` y auxiliares privados resumidos. No convertir la especificación en un listado de líneas del código ni expandir los auxiliares para simular una API pública. Extrae cada clase/módulo, operación, visibilidad, entrada, salida, efecto y error. Conserva sobrecargas, interfaces y relaciones. Expón una matriz `requisito → clase/operación → criterio observable → prueba`.

Los criterios obligatorios del componente son:

1. Mantener aserciones de comportamiento público, permisos, aislamiento, límites e idempotencia.
2. Proteger contra destino remoto o base no *_test; correo file y fixtures sintéticas.
3. Separar pruebas unitarias, integración PHP/MySQL/HTTP, web, JVM, instrumentación y hardware; omitir no es pasar.
4. El runner devuelve fallo ante una aserción fallida y resume ejecutadas/omitidas. Regenerar fixture Android cuando cambie la contraseña inicial.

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

Ejecutar php src/tests/ejecutar-tests.php --integracion --web en entorno local de README. Ejecutar las tareas JVM por separado. Comprobar que una aserción controladamente inválida se registra como fallo en un fixture aislado, sin alterar suites versionadas.

Comprueba además correspondencia de todos los bloques del diseño con los archivos generados, enlaces y consumidores de contratos. No acceder a campos privados desde pruebas. No sustituir pruebas por capturas ni considerar compilación como prueba de hardware. Usa comandos reales del README; estas etiquetas /specify, /plan, /tasks, /implement y /verify son fases de trabajo, no comandos de terminal ni una dependencia obligatoria de Spec Kit.

## 6. Entrega y definición de terminado

Entrega la matriz de trazabilidad cerrada, archivos generados/modificados, decisiones de diseño y comandos con resultados. Distingue pasado, fallido, omitido y bloqueado. Señala cualquier contrato sin implementar; no afirmar cobertura completa si quedan stubs o pruebas no ejecutadas. El componente se termina cuando cumple sus criterios y las dependencias mantienen compatibilidad.

## Límites de ejecución

- No publicar, hacer commit/push/merge, desplegar, ejecutar escrituras en producción, crear copias de seguridad, iniciar emuladores, instalar en teléfonos ni flashear automáticamente.
- No editar agents ni introducir secretos o datos personales. La configuración privada se suministra por entorno.
- Autoría del equipo según AUTHORS.md; firmware conserva la atribución original de Jordi Bataller i Mascarell.

## Inventario de clases y módulos que deben generarse

- `administracion-test` — `src/tests/administracion-test.php` (0 operaciones propias).
- `DatosMysql` — `src/tests/apoyo/DatosMysql.php` (0 operaciones propias).
- `EntornoLocal` — `src/tests/apoyo/EntornoLocal.php` (1 operaciones propias).
- `Mysql` — `src/tests/apoyo/Mysql.php` (5 operaciones propias).
- `CasoOmitido` — `src/tests/apoyo/Pruebas.php` (0 operaciones propias).
- `Pruebas` — `src/tests/apoyo/Pruebas.php` (3 operaciones propias).
- `Pruebas` — `src/tests/apoyo/Pruebas.php` (7 operaciones propias).
- `ServidorSmtpFalso` — `src/tests/apoyo/ServidorSmtpFalso.php` (0 operaciones propias).
- `BasePrueba` — `src/tests/apoyo/Sqlite.php` (2 operaciones propias).
- `Validacion` — `src/tests/apoyo/Validacion.php` (1 operaciones propias).
- `contrato-rest` — `src/tests/casos/admin/contrato-rest.php` (0 operaciones propias).
- `organizaciones-llaveros` — `src/tests/casos/admin/organizaciones-llaveros.php` (0 operaciones propias).
- `plantillas` — `src/tests/casos/correo/plantillas.php` (0 operaciones propias).
- `smtp` — `src/tests/casos/correo/smtp.php` (0 operaciones propias).
- `alta-trabajador` — `src/tests/casos/integracion/alta-trabajador.php` (0 operaciones propias).
- `contacto` — `src/tests/casos/integracion/contacto.php` (0 operaciones propias).
- `limites` — `src/tests/casos/integracion/limites.php` (0 operaciones propias).
- `orden-historico` — `src/tests/casos/integracion/orden-historico.php` (0 operaciones propias).
- `ozono` — `src/tests/casos/integracion/ozono.php` (0 operaciones propias).
- `primer-acceso` — `src/tests/casos/integracion/primer-acceso.php` (0 operaciones propias).
- `recuperacion-tokens` — `src/tests/casos/integracion/recuperacion-tokens.php` (0 operaciones propias).
- `recuperacion` — `src/tests/casos/integracion/recuperacion.php` (0 operaciones propias).
- `recursos` — `src/tests/casos/integracion/recursos.php` (0 operaciones propias).
- `revocacion` — `src/tests/casos/integracion/revocacion.php` (0 operaciones propias).
- `rutas-privadas` — `src/tests/casos/integracion/rutas-privadas.php` (0 operaciones propias).
- `sesiones` — `src/tests/casos/integracion/sesiones.php` (0 operaciones propias).
- `temperatura` — `src/tests/casos/integracion/temperatura.php` (0 operaciones propias).
- `cuentas` — `src/tests/casos/jefe/cuentas.php` (0 operaciones propias).
- `inventario` — `src/tests/casos/jefe/inventario.php` (0 operaciones propias).
- `historial` — `src/tests/casos/logica/historial.php` (0 operaciones propias).
- `mapa` — `src/tests/casos/logica/mapa.php` (0 operaciones propias).
- `perfil-llavero` — `src/tests/casos/logica/perfil-llavero.php` (0 operaciones propias).
- `sesion-mediciones` — `src/tests/casos/logica/sesion-mediciones.php` (0 operaciones propias).
- `cupos` — `src/tests/casos/organizacion/cupos.php` (0 operaciones propias).
- `datos` — `src/tests/casos/organizacion/datos.php` (0 operaciones propias).
- `jefes` — `src/tests/casos/organizacion/jefes.php` (0 operaciones propias).
- `parques` — `src/tests/casos/organizacion/parques.php` (0 operaciones propias).
- `administracion` — `src/tests/casos/paneles/administracion.php` (0 operaciones propias).
- `organizacion` — `src/tests/casos/paneles/organizacion.php` (0 operaciones propias).
- `rutas-http` — `src/tests/casos/paneles/rutas-http.php` (0 operaciones propias).
- `rutas` — `src/tests/casos/paneles/rutas.php` (0 operaciones propias).
- `conversacion` — `src/tests/casos/soporte/conversacion.php` (0 operaciones propias).
- `ozono` — `src/tests/casos/validacion/ozono.php` (0 operaciones propias).
- `temperatura` — `src/tests/casos/validacion/temperatura.php` (0 operaciones propias).
- `logica-fake.test` — `src/tests/casos/web/logica-fake.test.cjs` (6 operaciones propias).
- `mapa.test` — `src/tests/casos/web/mapa.test.cjs` (0 operaciones propias).
- `config-pruebas.ejemplo` — `src/tests/config-pruebas.ejemplo.php` (0 operaciones propias).
- `correo-test` — `src/tests/correo-test.php` (0 operaciones propias).
- `ejecutar-tests` — `src/tests/ejecutar-tests.php` (1 operaciones propias).
- `integracion` — `src/tests/integracion.php` (0 operaciones propias).
- `jefe-parque-test` — `src/tests/jefe-parque-test.php` (0 operaciones propias).
- `logica-negocio-test` — `src/tests/logica-negocio-test.php` (0 operaciones propias).
- `organizacion-test` — `src/tests/organizacion-test.php` (0 operaciones propias).
- `paneles-test` — `src/tests/paneles-test.php` (0 operaciones propias).
- `preparar-android` — `src/tests/preparar-android.php` (0 operaciones propias).
- `recorrido-integracion-test` — `src/tests/recorrido-integracion-test.php` (0 operaciones propias).
- `soporte-test` — `src/tests/soporte-test.php` (0 operaciones propias).
- `validaciones-test` — `src/tests/validaciones-test.php` (0 operaciones propias).
- `web-test` — `src/tests/web-test.php` (0 operaciones propias).
