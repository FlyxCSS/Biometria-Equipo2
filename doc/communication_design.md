# Diseño de communication

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

`plesk-index.php` carga la aplicación privada desde la entrada pública; `ContextoWeb.php` resuelve la base de instalación y traduce errores; `ServidorRest.php` valida transporte, autentica y despacha rutas conocidas a LogicaNegocio. `src/router.php` es el adaptador de desarrollo local y no constituye una carpeta adicional de componente.

**Entrada:** método, ruta, Bearer, parámetros y objeto JSON de tamaño limitado. **Salida:** `{ok,data}` o `{ok:false,error:{codigo,mensaje,campos}}`, estado HTTP y cabeceras sin caché para datos autenticados. JSON no objeto, método incorrecto y rutas desconocidas se rechazan antes del negocio. Se preserva la base /senda sin concatenar parámetros del usuario en SQL.

**Familias REST:** sesiones y contraseña; recuperaciones; trabajadores; organizaciones y estado de sus cuentas; parques y cupos; jefes; catálogo y vínculo de llaveros; mediciones propias y por parque; recorridos y detalle autorizado; solicitudes públicas; consultas/mensajes/estado; asistente. Los nombres exactos y métodos permitidos se mantienen en el mapa de atenderApi(), no en una segunda lista de reglas de negocio.

**Seguridad:** rol, organización y parque se resuelven desde la sesión; el adaptador no convierte un parámetro de ruta en un permiso. Límite de cuerpo específico para fotos/rutas, validación de JSON y limitación de intentos. No publicar configuración ni archivos de tools mediante la entrada pública.

**Pruebas:** recorrido-integracion-test.php y administracion-test.php --http verifican JSON, errores, permisos, rutas, sesiones y persistencia con HTTP/MySQL locales.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Operaciones implementadas

| Archivo / operación | Responsabilidad |
|---|---|
| ContextoWeb.php · `rutaBaseAplicacion` | Permite instalar SENDA en su propia carpeta, sin cambiar otras webs del dominio. |
| ContextoWeb.php · `rutaPeticionAplicacion` | Retira únicamente el prefijo de esta instalación, respetando los demás proyectos. |
| ContextoWeb.php · `__construct` | Construye ErrorApi. Adaptación de entradas y salidas entre clientes y negocio. |
| ContextoWeb.php · `estadoErrorDominio` | Devuelve match ($error->codigo) { calculado a partir del estado y parámetros actuales. |
| ServidorRest.php · `responderJson` | Envía JSON uniforme sin permitir que se almacenen credenciales en caché. |
| ServidorRest.php · `leerJson` | Exige JSON pequeño y válido; no acepta listas como cuerpo de una operación. |
| ServidorRest.php · `atenderApi` | Despacha solo las rutas conocidas con su método y permisos. |

## Referencias de implementación

- [Código del componente](../src/communication/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/communication_prompt.md).
