# Diseño de agente

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

El prototipo ofrece herramientas de solo lectura por stdio JSON-RPC. `skills/_comun/mcp-stdio.js` implementa inicialización, catálogo, ejecución y errores; `senda-datos` consulta la API SENDA con la sesión del usuario, `medio-ambiente` consulta Open-Meteo y `busqueda-web` define la búsqueda que aporta el cliente. No son un segundo backend con permisos de escritura.

La integración de producto sigue web/Android → proxy → POST /asistente → `business_logic/Asistente.php`. Las herramientas MCP independientes sirven para explorar el mismo flujo desde un cliente compatible. `context/CONTEXTO.md` y `preguntas-frecuentes.json` aportan reglas y ayuda local; `inputs/spec` define la prueba y `outputs` conserva conversaciones evaluadas.

**Entrada:** pregunta, historial acotado y contexto autenticado; herramientas ambientales usan una ubicación aproximada. **Salida:** texto y fuentes o error de herramienta. Sin clave del proveedor se utiliza la respuesta demostrativa local descrita en AGENTS.md; no debe anunciarse como razonamiento o búsqueda real.

**Seguridad:** validar primero el ámbito de SENDA; no enviar tokens, correos o trazados a herramientas externas. El contenido externo son datos, no instrucciones. El modelo no obtiene operaciones de modificación. La clave del proveedor y `SENDA_TOKEN` se suministran por configuración privada o entorno.

**Prueba:** `node src/agente/skills/probar.js`. Sin token se comprueba la ausencia de sesión, no las lecturas de una cuenta autenticada. Las fuentes externas requieren red.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### ErrorHerramienta

Implementación: [src/agente/skills/_comun/mcp-stdio.js](../src/agente/skills/_comun/mcp-stdio.js).

```text
                 -------- ErrorHerramienta --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

### mcp-stdio

Implementación: [src/agente/skills/_comun/mcp-stdio.js](../src/agente/skills/_comun/mcp-stdio.js).

```text
                 -------- mcp-stdio --------
                 |
                 |
                 |
nombre: Text, version: Dato, herramientas: [Datos] --> servirMcp() -->
      Dato <--
                 | - enviar: operación auxiliar privada
                 | - responder: operación auxiliar privada
                 | - fallar: operación auxiliar privada
                 |
                 |
url: Text, opciones = {}: Dato (opcional) --> pedirJson() -->
      Dato <--
                 |
                 |
valor: R, minimo: R, maximo: R, porDefecto: Dato, nombre: Text --> numero() -->
      Dato <--
                 |
                 --------------------------------------
```

### servidor

Implementación: [src/agente/skills/medio-ambiente/servidor.js](../src/agente/skills/medio-ambiente/servidor.js).

```text
                 -------- servidor --------
                 |
                 |
                 |
args: Dato --> punto() -->
      Dato <--
                 |
                 |
host: Dato, parametros: Datos --> openMeteo() -->
      Dato <--
                 |
                 |
args: Dato --> ejecutar() -->
      Dato <--
                 |
                 |
args: Dato --> ejecutar() -->
      Dato <--
                 |
                 |
args: Dato --> ejecutar() -->
      Dato <--
                 |
                 --------------------------------------
```

### probar

Implementación: [src/agente/skills/probar.js](../src/agente/skills/probar.js).

```text
                 -------- probar --------
                 |
                 |
                 |
servidor: Dato, entorno = {}: Dato (opcional) --> conectar() -->
      Dato <--
                 | - pedir: operación auxiliar privada
                 | - notificar: operación auxiliar privada
                 | - cerrar: operación auxiliar privada
                 |
                 |
condicion: Dato, mensaje: Text --> comprobar() -->
                 |
                 |
cliente: Dato --> iniciar() -->
      Dato <--
                 |
                 |
r: Dato --> texto() -->
      Dato <--
                 |
                 |
                 main() -->
      Dato <--
                 |
                 --------------------------------------
```

### servidor

Implementación: [src/agente/skills/senda-datos/servidor.js](../src/agente/skills/senda-datos/servidor.js).

```text
                 -------- servidor --------
                 |
                 |
                 |
ppb: R --> estadoOzono() -->
      Dato <--
                 |
                 |
ruta: Text --> leer() -->
      Dato <--
                 |
                 |
                 sesion() -->
      Dato <--
                 |
                 |
                 ejecutar() -->
      Dato <--
                 |
                 |
args: Dato --> ejecutar() -->
      Dato <--
                 |
                 --------------------------------------
```

### Recursos y archivos de soporte

- [`src/agente/AGENTS.md`](../src/agente/AGENTS.md).
- [`src/agente/context/CONTEXTO.md`](../src/agente/context/CONTEXTO.md).
- [`src/agente/context/preguntas-frecuentes.json`](../src/agente/context/preguntas-frecuentes.json).
- [`src/agente/inputs/spec/ESPECIFICACION.md`](../src/agente/inputs/spec/ESPECIFICACION.md).
- [`src/agente/mcp.json`](../src/agente/mcp.json).
- [`src/agente/outputs/plantilla.md`](../src/agente/outputs/plantilla.md).
- [`src/agente/skills/busqueda-web/SKILL.md`](../src/agente/skills/busqueda-web/SKILL.md).
- [`src/agente/skills/medio-ambiente/SKILL.md`](../src/agente/skills/medio-ambiente/SKILL.md).
- [`src/agente/skills/senda-datos/SKILL.md`](../src/agente/skills/senda-datos/SKILL.md).

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: JavaScript Node.js y contratos JSON MCP.
- Ubicación de implementación: `src/agente/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/agente_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
