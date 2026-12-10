# Prompt para generar microprocesador mediante Spec Driven Development

## Rol y objetivo

Actúa como desarrollador del componente `microprocesador` de SENDA. Genera o actualiza `src/microprocesador/` siguiendo la especificación adjunta `doc/microprocesador_design.md`. Alcance: sketch C++ de sensor, batería, LED, serie y publicación BLE. El diseño es la fuente de verdad: este prompt organiza su implementación, no reemplaza sus contratos.

## Entradas que se entregan junto a este prompt

- [Diseño del componente](../microprocesador_design.md), completo: Diseño del Componente, Aclaraciones del Diseño y Reglas Generales, incluidos los bloques de todas las clases y módulos.
- [Plantilla y notación docente](../materiales/referencias/plantilla-sdd.md).
- [README](../../README.md), para alcance Sprint 3, adelantos Sprint 4 y comandos de validación.
- Código y pruebas existentes si se trata de una modificación; recursos visuales y dependencias versionadas necesarios. Si se genera desde una carpeta vacía, los diseños de las dependencias deben acompañar al principal.
- No se adjuntan local.php, contraseñas, sesiones, datos personales ni claves de proveedor.

## 1. /specify — Contratos y aceptación

Antes de escribir código, interpreta cada diagrama vertical del diseño: estado junto a la barra, entradas a la izquierda, resultado debajo con `<--`, operaciones estáticas con `--x` y auxiliares privados resumidos. No convertir la especificación en un listado de líneas del código ni expandir los auxiliares para simular una API pública. Extrae cada clase/módulo, operación, visibilidad, entrada, salida, efecto y error. Conserva sobrecargas, interfaces y relaciones. Expón una matriz `requisito → clase/operación → criterio observable → prueba`.

Los criterios obligatorios del componente son:

1. Mantener las clases Medidor, Publicador, EmisoraBLE, Bateria, LED y PuertoSerie y helpers reales del diseño; conservar atribución original de Jordi Bataller i Mascarell.
2. Major combina tipo y contador; Minor codifica O₃ entero y temperatura con signo en centésimas de acuerdo con Android.
3. Batería no disponible no se presenta como lectura válida. Selección fake explícita, nunca respuesta ficticia de servidor.
4. Conservar comportamiento de temporización y distinguir calibración/carcasa/agua/caídas como ensayos físicos pendientes.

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

Compilar con arduino-cli compile --fqbn adafruit:nrf52:sparkfunnrf52840mini src/microprocesador. No flashear automáticamente. Pruebas físicas de señal/calibración requieren placa y autorización separadas.

Comprueba además correspondencia de todos los bloques del diseño con los archivos generados, enlaces y consumidores de contratos. No acceder a campos privados desde pruebas. No sustituir pruebas por capturas ni considerar compilación como prueba de hardware. Usa comandos reales del README; estas etiquetas /specify, /plan, /tasks, /implement y /verify son fases de trabajo, no comandos de terminal ni una dependencia obligatoria de Spec Kit.

## 6. Entrega y definición de terminado

Entrega la matriz de trazabilidad cerrada, archivos generados/modificados, decisiones de diseño y comandos con resultados. Distingue pasado, fallido, omitido y bloqueado. Señala cualquier contrato sin implementar; no afirmar cobertura completa si quedan stubs o pruebas no ejecutadas. El componente se termina cuando cumple sus criterios y las dependencias mantienen compatibilidad.

## Límites de ejecución

- No publicar, hacer commit/push/merge, desplegar, ejecutar escrituras en producción, crear copias de seguridad, iniciar emuladores, instalar en teléfonos ni flashear automáticamente.
- No editar agents ni introducir secretos o datos personales. La configuración privada se suministra por entorno.
- Autoría del equipo según AUTHORS.md; firmware conserva la atribución original de Jordi Bataller i Mascarell.

## Inventario de clases y módulos que deben generarse

- `Bateria` — `src/microprocesador/Bateria.h` (1 operaciones propias).
- `EmisoraBLE` — `src/microprocesador/EmisoraBLE.h` (10 operaciones propias).
- `LED` — `src/microprocesador/LED.h` (5 operaciones propias).
- `LED` — `src/microprocesador/LED.h` (1 operaciones propias).
- `Medidor` — `src/microprocesador/Medidor.h` (7 operaciones propias).
- `Publicador` — `src/microprocesador/Publicador.h` (2 operaciones propias).
- `Publicador` — `src/microprocesador/Publicador.h` (3 operaciones propias).
- `PuertoSerie` — `src/microprocesador/PuertoSerie.h` (3 operaciones propias).
- `microprocesador` — `src/microprocesador/microprocesador.ino` (4 operaciones propias).
