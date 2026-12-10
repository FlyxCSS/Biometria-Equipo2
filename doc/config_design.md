# Diseño de config

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

`example.php` enumera las opciones de conexión, entorno, URL de aplicación, correo y asistente. No contiene credenciales de despliegue. La configuración efectiva se carga desde SENDA_CONFIG o local.php privado, excluido de Git.

**Entrada:** ruta de configuración y variables de entorno admitidas. **Salida:** configuración validada para PDO, sesiones, límites, correo y proveedor del asistente. Producción usa HTTPS y un usuario de base limitado; un entorno local no autoriza ejecutar tests contra producción.

Correo puede utilizar buzón de archivos en pruebas o SMTP/transportes configurados en producción. La aceptación SMTP no prueba que exista un buzón ni que se lea el mensaje. Clave del asistente, contraseña SMTP y tokens no aparecen en diseños, prompts, fixtures compartidos ni logs públicos.

**Pruebas:** EntornoLocal y Mysql.php rechazan integración fuera de localhost, base *_test o correo que no sea file. La configuración de Gradle del usuario controla SENDA_API_BASE para Android sin versionar secretos.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### Contrato del registro Configuracion

`example.php` devuelve un registro asociativo. El consumidor `business_logic/Apoyo.php::configuracion` lo valida; `conectar` crea PDO. No se genera una clase Configuracion ni una conexión durante la carga de la plantilla.

```text
                 -------- Configuracion --------
                 | - dsn: Text
                 | - db_user: Text
                 | - db_password: Text
                 | - app_url: Text
                 | - environment: Text
                 | - mail_transport: Text
                 | - mail_from: Text
                 | - smtp_host: Text
                 | - smtp_port: Z
                 | - smtp_user: Text
                 | - smtp_password: Text
                 | - mail_directory: Text
                 | - session_hours: Z
                 | - asistente_api_key: Text
                 |
                 --------------------------------------
```

El registro se obtiene al incluir el archivo PHP (`return [...]`); no declara una clase ni una función pública adicional.

| Clave del registro | Tipo lógico |
|---|---|
| `dsn` | Text |
| `db_user` | Text |
| `db_password` | Text |
| `app_url` | Text |
| `environment` | Text |
| `mail_transport` | Text |
| `mail_from` | Text |
| `smtp_host` | Text |
| `smtp_port` | Z |
| `smtp_user` | Text |
| `smtp_password` | Text |
| `mail_directory` | Text |
| `session_hours` | Z |
| `asistente_api_key` | Text |


La plantilla conserva placeholders. `dsn`, `db_user`, `db_password` y `app_url` son requeridos por el cargador; las opciones restantes tienen el valor explícito de la plantilla o el predeterminado del consumidor. `mail_transport` selecciona file, smtp o mail. Los límites, duraciones y puertos son enteros; rutas y URLs son texto. La clave del asistente es opcional; sin ella se usa el modo de demostración identificado como tal.


- No escribir valores reales de credenciales en este registro versionado.
- Resolver configuración efectiva mediante SENDA_CONFIG/local.php fuera del acceso público; los consumidores validan valores antes de usarlos.

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: PHP: plantilla de configuración privada.
- Ubicación de implementación: `src/config/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de suscripción o carcasa en funcionalidades existentes.

### Referencias

- [Prompt de generación SDD](prompts/config_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
