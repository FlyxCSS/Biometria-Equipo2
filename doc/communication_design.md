# Diseño de communication

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

`plesk-index.php` carga la aplicación privada desde la entrada pública; `ContextoWeb.php` resuelve la base de instalación y traduce errores; `ServidorRest.php` valida transporte, autentica y despacha rutas conocidas a LogicaNegocio. `src/router.php` es el adaptador de desarrollo local y no constituye una carpeta adicional de componente.

**Entrada:** método, ruta, Bearer, parámetros y objeto JSON de tamaño limitado. **Salida:** `{ok,data}` o `{ok:false,error:{codigo,mensaje,campos}}`, estado HTTP y cabeceras sin caché para datos autenticados. JSON no objeto, método incorrecto y rutas desconocidas se rechazan antes del negocio. Se preserva la base /senda sin concatenar parámetros del usuario en SQL.

**Familias REST:** sesiones y contraseña; recuperaciones; trabajadores; organizaciones y estado de sus cuentas; parques y cupos; jefes; catálogo y vínculo de llaveros; mediciones propias y por parque; recorridos y detalle autorizado; solicitudes públicas; consultas/mensajes/estado; asistente. Los nombres exactos y métodos permitidos se mantienen en el mapa de atenderApi(), no en una segunda lista de reglas de negocio.

**Seguridad:** rol, organización y parque se resuelven desde la sesión; el adaptador no convierte un parámetro de ruta en un permiso. Límite de cuerpo específico para fotos/rutas, validación de JSON y limitación de intentos. No publicar configuración ni archivos de tools mediante la entrada pública.

**Pruebas:** recorrido-integracion-test.php y administracion-test.php --http verifican JSON, errores, permisos, rutas, sesiones y persistencia con HTTP/MySQL locales.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### ErrorApi

Implementación: [src/communication/ContextoWeb.php](../src/communication/ContextoWeb.php).

```text
                 -------- ErrorApi --------
                 | + estado: Z
                 | + codigo: Text
                 | + campos: Datos
                 |
                 |
                 |
estado: Z, codigo: Text, mensaje: Text, campos: Datos (opcional) --> __construct() -->
      ErrorApi <--
                 |
                 --------------------------------------
```

### ContextoWeb

Implementación: [src/communication/ContextoWeb.php](../src/communication/ContextoWeb.php).

```text
                 -------- ContextoWeb --------
                 |
                 |
                 |
                 rutaBaseAplicacion() -->
      Text <--
                 |
                 |
                 rutaPeticionAplicacion() -->
      Text | Nulo <--
                 |
                 |
error: ErrorDominio --> estadoErrorDominio() -->
      Z <--
                 |
                 --------------------------------------
```

### ServidorRest

Implementación: [src/communication/ServidorRest.php](../src/communication/ServidorRest.php).

```text
                 -------- ServidorRest --------
                 |
                 |
                 |
estado: Z, contenido: Datos --> responderJson() -->
      Dato <--
                 |
                 |
maximo: Z (opcional) --> leerJson() -->
      Datos <--
                 |
                 |
                 atenderApi() -->
      Dato <--
                 |
                 --------------------------------------
```

Rutas de suscripción (Bearer obligatorio):

- `GET /api/v1/organizacion/suscripcion` (organización): estado, importe, facturas e intentos de pago propios.
- `POST /api/v1/organizacion/suscripcion/pagos` (organización): pasarela simulada; 201 con recibo y factura, 402 `PAGO_RECHAZADO`, 409 `RENOVACION_ANTICIPADA`, 422 con los campos de la tarjeta. Limitado por cuenta e IP.
- `GET /api/v1/admin/suscripciones` (proveedor): estado y vencimiento de todas las organizaciones, métricas y facturas.
- `GET /api/v1/facturas/{id}/factura.pdf` y `/recibo.pdf` (proveedor u organización propietaria): `application/pdf` como descarga; 404 `FACTURA_NO_EXISTE` si no es suya.

### plesk-index

Implementación: [src/communication/plesk-index.php](../src/communication/plesk-index.php).

```text
                 -------- plesk-index --------
                 |
                 |
                 |
                 |
                 --------------------------------------
```

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: PHP 8 y reglas Apache.
- Ubicación de implementación: `src/communication/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/communication_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
