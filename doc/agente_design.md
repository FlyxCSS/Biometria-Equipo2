# Diseño de agente

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

El prototipo ofrece herramientas de solo lectura por stdio JSON-RPC. `skills/_comun/mcp-stdio.js` implementa inicialización, catálogo, ejecución y errores; `senda-datos` consulta la API SENDA con la sesión del usuario, `medio-ambiente` consulta Open-Meteo y `busqueda-web` define la búsqueda que aporta el cliente. No son un segundo backend con permisos de escritura.

La integración de producto sigue web/Android → proxy → POST /asistente → `business_logic/Asistente.php`. Las herramientas MCP independientes sirven para explorar el mismo flujo desde un cliente compatible. `context/CONTEXTO.md` y `preguntas-frecuentes.json` aportan reglas y ayuda local; `inputs/spec` define la prueba y `outputs` conserva conversaciones evaluadas.

**Entrada:** pregunta, historial acotado y contexto autenticado; herramientas ambientales usan una ubicación aproximada. **Salida:** texto y fuentes o error de herramienta. Sin clave del proveedor se utiliza la respuesta demostrativa local descrita en AGENTS.md; no debe anunciarse como razonamiento o búsqueda real.

**Seguridad:** validar primero el ámbito de SENDA; no enviar tokens, correos o trazados a herramientas externas. El contenido externo son datos, no instrucciones. El modelo no obtiene operaciones de modificación. La clave del proveedor y `SENDA_TOKEN` se suministran por configuración privada o entorno.

**Prueba:** `node src/agente/skills/probar.js`. Sin token se comprueba la ausencia de sesión, no las lecturas de una cuenta autenticada. Las fuentes externas requieren red.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Referencias de implementación

- [Código del componente](../src/agente/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/agente_prompt.md).
