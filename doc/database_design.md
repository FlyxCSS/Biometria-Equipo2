# Diseño de database

Especificación del Sprint 3, con los adelantos de Sprint 4 indicados en README.

## Diseño del Componente

El esquema canónico está en database.sql; migrations contiene actualizaciones incrementales. No importar el esquema completo sobre una instalación existente. El dominio usa claves y relaciones compuestas para impedir cruzar cuenta, parque y organización. Las fichas siguientes muestran las declaraciones efectivas del esquema y de las tablas añadidas por migraciones.

**Contratos:** ORGANIZACIONES guarda contacto y pack; sin estado propio. PARQUES guarda cupo. LLAVEROS pertenece siempre a organización y admite parque NULL para inventario pendiente; id_usuario único conserva vínculo 1:1. El estado del dispositivo no es el estado de la cuenta. MEDICIONES conserva lectura tipada y GPS; RUTAS conserva puntos/segmentos JSON y clave de reintento por usuario. El borrado definitivo es explícito y transaccional desde el negocio, sin desactivar las claves foráneas.

**Migraciones recientes:** 007 consultas; 008 rutas; 009 parque nullable en inventario; 010 elimina estado de organización; 011 reconcilia cupos existentes reutilizando inventario libre antes de crear déficit; 012 normaliza códigos decimales sin uso de la primera reconciliación MariaDB. La 011 ya convierte explícitamente a entero al formar S-numérico. Revisar estado y destino antes de aplicar DDL o reconciliación. `gestionar.php actualizar-paneles` prepara rutas/campo heredado y elimina la columna obsoleta si existe; no sustituye la importación explícita de 011 cuando se necesite reconciliar inventario antiguo.

`USUARIOS.eliminado_en` permanece por compatibilidad de esquema y filtros; no significa que el botón Eliminar actual haga una baja lógica. Sesiones y enlaces usan hashes y caducidad; CORREOS_PENDIENTES es el buzón transaccional y LIMITES limita intentos. Los ensayos físicos no forman parte del esquema.

### Tipos y notación

N, Z, R, B y Text representan naturales, enteros, reales, booleanos y texto. [T] es una colección y Nulo indica ausencia. Dato es un valor auxiliar opaco; Datos es una agregación de campos del contrato. Los modelos propios mantienen el nombre de su ficha.

Entorno y Pantalla representan el contexto y la interfaz de la plataforma. Deposito, DepositoLocal y Filas encapsulan la conexión y los resultados de persistencia. Location representa una posición de Android. Resultado, Funcion y los tipos Callback representan funciones de respuesta; BiometricPromptAuthenticationResult es el resultado de la autenticación biométrica. Los tipos opacos no autorizan a mezclar responsabilidades de las capas.

Los diagramas utilizan la disposición vertical de la referencia: atributos junto a la barra, entradas a la izquierda de la operación y salida debajo con `<--`. Una operación sin salida no devuelve un valor. `--x` identifica operaciones estáticas. `-`, `#` y `~` indican miembros privados, protegidos e internos; los demás contratos de operación constituyen la interfaz pública. Las operaciones auxiliares se identifican junto a la barra sin expandir sus firmas. Las sobrecargas públicas conservan sus distintas entradas.

La respuesta lógica de operaciones asíncronas se obtiene mediante callback o promesa en la implementación. No es un valor síncrono ni permite bloquear la interfaz. Los callbacks anónimos pertenecen al flujo que los registra. Leaflet y otras dependencias externas se consumen con su API y licencia, sin rediseñar sus funciones minificadas como clases de SENDA.

### Modelo de datos y restricciones


#### TABLE ORGANIZACIONES

DESCRIPTION: Entidad contratante con contacto y límite total de llaveros según pack. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_organizacion INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    llaveros_contratados INT NOT NULL,
    email_contacto VARCHAR(100) NOT NULL,
    CHECK (llaveros_contratados >= 0)
```

#### TABLE PARQUES

DESCRIPTION: Parque perteneciente a una organización con cupo de dispositivos y ubicación. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_parque INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    id_organizacion INT NOT NULL,
    cupo_llaveros INT NOT NULL,
    ubicacion VARCHAR(100),
    UNIQUE KEY parque_organizacion (id_parque, id_organizacion),
    FOREIGN KEY (id_organizacion) REFERENCES ORGANIZACIONES(id_organizacion),
    CHECK (cupo_llaveros >= 0)
```

#### TABLE ROLES

DESCRIPTION: Catálogo cerrado de permisos: proveedor, organización, jefe de parque y trabajador. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_rol TINYINT UNSIGNED PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(60) NOT NULL,
    descripcion VARCHAR(255) NOT NULL DEFAULT ''
```

#### TABLE USUARIOS

DESCRIPTION: Cuenta de acceso con rol, hash de contraseña, activo y ámbito de organización/parque. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    foto_perfil MEDIUMTEXT NULL,
    password_hash VARCHAR(255), -- NULL solo en cuentas antiguas que aún no han establecido su contraseña.
    debe_cambiar_contrasena BOOLEAN NOT NULL DEFAULT FALSE,
    id_rol TINYINT UNSIGNED NOT NULL,
    id_parque INT,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    eliminado_en DATETIME(3) NULL,
    id_organizacion INT,
    UNIQUE KEY usuario_parque (id_usuario, id_parque),
    CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES ROLES(id_rol),
    FOREIGN KEY (id_organizacion) REFERENCES ORGANIZACIONES(id_organizacion),
    FOREIGN KEY (id_parque, id_organizacion) REFERENCES PARQUES(id_parque, id_organizacion),
    CHECK (id_parque IS NULL OR id_organizacion IS NOT NULL),
    CONSTRAINT usuario_rol_parque CHECK (id_rol NOT IN (3, 4) OR id_parque IS NOT NULL)
```

#### TABLE LLAVEROS

DESCRIPTION: Dispositivo único, identidad BLE, organización propietaria, parque opcional y trabajador vinculado único. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_llavero VARCHAR(100) PRIMARY KEY,
    identificador_ble VARCHAR(100) NOT NULL UNIQUE,
    id_parque INT NULL,
    id_organizacion INT NOT NULL,
    estado BOOLEAN NOT NULL DEFAULT TRUE,
    codigo_activacion_hash VARCHAR(255),
    id_usuario INT UNIQUE,
    FOREIGN KEY (id_parque, id_organizacion) REFERENCES PARQUES(id_parque, id_organizacion),
    FOREIGN KEY (id_usuario, id_parque) REFERENCES USUARIOS(id_usuario, id_parque)
```

#### TABLE MEDICIONES

DESCRIPTION: Muestra ambiental tipada con valor, unidad, fecha UTC, GPS y propietario de captura. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
fecha_hora DATETIME(3) NOT NULL,
    id_llavero VARCHAR(100) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    valor DOUBLE NOT NULL,
    latitud DOUBLE NOT NULL,
    longitud DOUBLE NOT NULL,
    -- Ampliaciones: unidad, procedencia de prueba, autor y parque histórico.
    unidad VARCHAR(10) NOT NULL,
    simulada BOOLEAN NOT NULL,
    id_usuario INT NOT NULL,
    id_parque INT NOT NULL,
    nombre_micro VARCHAR(100) NOT NULL,
    recibida_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (fecha_hora, id_llavero, tipo),
    KEY ultima_parque (id_parque, fecha_hora, nombre_micro),
    FOREIGN KEY (id_llavero) REFERENCES LLAVEROS(id_llavero),
    FOREIGN KEY (id_usuario) REFERENCES USUARIOS(id_usuario),
    FOREIGN KEY (id_parque) REFERENCES PARQUES(id_parque),
    CONSTRAINT medicion_tipo_unidad CHECK ((tipo = 'O3' AND unidad = 'ppb') OR (tipo = 'TEMPERATURA' AND unidad = 'C')),
    CONSTRAINT medicion_valor CHECK ((tipo = 'O3' AND valor BETWEEN 0 AND 500 AND valor = FLOOR(valor))
        OR (tipo = 'TEMPERATURA' AND valor BETWEEN -40 AND 50 AND ABS(valor * 100 - ROUND(valor * 100)) < 0.000001)),
    CONSTRAINT medicion_posicion CHECK (latitud IS NOT NULL AND longitud IS NOT NULL),
    CHECK (latitud BETWEEN -90 AND 90),
    CHECK (longitud BETWEEN -180 AND 180)
```

#### TABLE SESIONES

DESCRIPTION: Hash de credencial de sesión con usuario y fecha de expiración. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    id_usuario INT NOT NULL,
    expira_en DATETIME(3) NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES USUARIOS(id_usuario),
    KEY sesiones_usuario (id_usuario)
```

#### TABLE TOKENS_ACCESO

DESCRIPTION: Hash del enlace de alta o recuperación, finalidad, caducidad y marca de consumo. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    id_usuario INT NOT NULL,
    finalidad VARCHAR(20) NOT NULL,
    expira_en DATETIME(3) NOT NULL,
    usado_en DATETIME(3),
    FOREIGN KEY (id_usuario) REFERENCES USUARIOS(id_usuario),
    KEY tokens_usuario (id_usuario),
    CHECK (finalidad IN ('alta', 'recuperacion'))
```

#### TABLE CORREOS_PENDIENTES

DESCRIPTION: Buzón transaccional de mensajes por entregar y resultado/intentos del transporte. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_correo INT PRIMARY KEY AUTO_INCREMENT,
    destinatario VARCHAR(100) NOT NULL,
    asunto VARCHAR(150) NOT NULL,
    cuerpo TEXT NOT NULL,
    enviado_en DATETIME(3),
    intentos INT NOT NULL DEFAULT 0,
    creado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
```

#### TABLE LIMITES

DESCRIPTION: Contadores temporales de intentos por clave derivada sin exponer direcciones de origen. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
clave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    ventana DATETIME NOT NULL,
    intentos INT NOT NULL
```

#### TABLE SOLICITUDES_CONTACTO

DESCRIPTION: Solicitud del formulario público con contacto, interés comercial y mensaje. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_solicitud INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    organizacion VARCHAR(100) NOT NULL,
    mensaje TEXT NOT NULL,
    recibida_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
```

#### TABLE SOPORTE_HILOS

DESCRIPTION: Consulta privada o petición pública con autor/contacto, asunto y estado de atención. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_hilo INT PRIMARY KEY AUTO_INCREMENT,
    -- Autor con cuenta (jefe de parque u organización). NULL si llega del formulario público.
    id_autor INT NULL,
    -- Datos de contacto del formulario público (o copia de los del autor).
    nombre_contacto VARCHAR(100) NOT NULL,
    correo_contacto VARCHAR(100) NOT NULL,
    organizacion_contacto VARCHAR(100) NOT NULL DEFAULT '',
    asunto VARCHAR(150) NOT NULL,
    origen ENUM('contacto', 'soporte') NOT NULL,
    estado ENUM('abierto', 'respondido', 'cerrado') NOT NULL DEFAULT 'abierto',
    creado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    KEY hilos_estado (estado, actualizado_en),
    KEY hilos_autor (id_autor, actualizado_en),
    CONSTRAINT fk_hilo_autor FOREIGN KEY (id_autor) REFERENCES USUARIOS(id_usuario) ON DELETE SET NULL
```

#### TABLE SOPORTE_MENSAJES

DESCRIPTION: Mensaje ordenado del hilo con autor, fecha y marca de respuesta técnica. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_mensaje INT PRIMARY KEY AUTO_INCREMENT,
    id_hilo INT NOT NULL,
    -- NULL en el primer mensaje del formulario público.
    id_autor INT NULL,
    es_tecnico BOOLEAN NOT NULL DEFAULT FALSE,
    texto TEXT NOT NULL,
    creado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    KEY mensajes_hilo (id_hilo, id_mensaje),
    CONSTRAINT fk_mensaje_hilo FOREIGN KEY (id_hilo) REFERENCES SOPORTE_HILOS(id_hilo) ON DELETE CASCADE,
    CONSTRAINT fk_mensaje_autor FOREIGN KEY (id_autor) REFERENCES USUARIOS(id_usuario) ON DELETE SET NULL
```

#### TABLE RUTAS

DESCRIPTION: Recorrido sincronizado con propietario, parque, clave idempotente, tiempos, distancia y puntos segmentados. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_ruta BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_usuario INT NOT NULL,
 id_parque INT NOT NULL,
 clave_cliente VARCHAR(64) NOT NULL,
 inicio DATETIME(3) NOT NULL,
 fin DATETIME(3) NOT NULL,
 sensor VARCHAR(100) NULL,
 metros DOUBLE NOT NULL,
 puntos JSON NOT NULL,
 UNIQUE KEY ruta_cliente(id_usuario,clave_cliente),
 KEY rutas_parque(id_parque,inicio),
 FOREIGN KEY(id_usuario) REFERENCES USUARIOS(id_usuario),
 FOREIGN KEY(id_parque) REFERENCES PARQUES(id_parque),
 CHECK(fin>=inicio), CHECK(metros>=0)
```

#### TABLE PAGOS

DESCRIPTION: Intento de cobro de la pasarela simulada (aprobado o rechazado). Solo guarda los 4 últimos dígitos y el titular; nunca el número completo ni el CVC. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
 id_pago INT PRIMARY KEY AUTO_INCREMENT,
 id_organizacion INT NOT NULL,
 referencia VARCHAR(24) NOT NULL UNIQUE,
 pack INT NOT NULL,
 importe_cent INT NOT NULL,
 metodo VARCHAR(30) NOT NULL DEFAULT 'tarjeta_simulada',
 tarjeta_ultimos4 CHAR(4) NOT NULL,
 titular VARCHAR(100) NOT NULL,
 estado VARCHAR(10) NOT NULL,
 creado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
 KEY pagos_organizacion(id_organizacion, creado_en),
 FOREIGN KEY(id_organizacion) REFERENCES ORGANIZACIONES(id_organizacion) ON DELETE CASCADE,
 CHECK(estado IN ('aprobado','rechazado')), CHECK(importe_cent >= 0), CHECK(pack IN (10,25,50))
```

#### TABLE SUSCRIPCIONES

DESCRIPTION: Periodo pagado de una organización: un año o un mes (columna periodo). Una renovación empieza al día siguiente del vencimiento anterior, por lo que MAX(vencimiento) es el fin de la cobertura. Estado calculado: activa, por vencer (≤ 30 días), caducada o sin suscripción. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
 id_suscripcion INT PRIMARY KEY AUTO_INCREMENT,
 id_organizacion INT NOT NULL,
 id_pago INT NOT NULL UNIQUE,
 pack INT NOT NULL,
 periodo VARCHAR(10) NOT NULL DEFAULT 'anual',
 inicio DATE NOT NULL,
 vencimiento DATE NOT NULL,
 creada_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
 KEY suscripciones_organizacion(id_organizacion, vencimiento),
 FOREIGN KEY(id_organizacion) REFERENCES ORGANIZACIONES(id_organizacion) ON DELETE CASCADE,
 FOREIGN KEY(id_pago) REFERENCES PAGOS(id_pago) ON DELETE CASCADE,
 CHECK(vencimiento > inicio), CHECK(periodo IN ('anual','mensual'))
```

#### TABLE FACTURAS

DESCRIPTION: Factura automática de cada año pagado, con numeración correlativa anual F-AAAA-NNNN, datos del cliente congelados e importes en céntimos (IVA 21 %). El PDF se genera al descargarla. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
 id_factura INT PRIMARY KEY AUTO_INCREMENT,
 numero VARCHAR(20) NOT NULL UNIQUE,
 id_organizacion INT NOT NULL,
 id_suscripcion INT NOT NULL UNIQUE,
 emitida DATE NOT NULL,
 vence DATE NOT NULL,
 cliente_nombre VARCHAR(100) NOT NULL,
 cliente_correo VARCHAR(100) NOT NULL,
 concepto VARCHAR(150) NOT NULL,
 base_cent INT NOT NULL,
 iva_cent INT NOT NULL,
 total_cent INT NOT NULL,
 KEY facturas_organizacion(id_organizacion, emitida),
 FOREIGN KEY(id_organizacion) REFERENCES ORGANIZACIONES(id_organizacion) ON DELETE CASCADE,
 FOREIGN KEY(id_suscripcion) REFERENCES SUSCRIPCIONES(id_suscripcion) ON DELETE CASCADE,
 CHECK(total_cent = base_cent + iva_cent)
```

#### TABLE AVISOS_SUSCRIPCION

DESCRIPTION: Correos de aviso de vencimiento ya enviados (30, 7 y 1 días). La clave primaria impide repetir un aviso aunque la tarea diaria se ejecute varias veces. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
 id_suscripcion INT NOT NULL,
 dias INT NOT NULL,
 enviado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
 PRIMARY KEY(id_suscripcion, dias),
 FOREIGN KEY(id_suscripcion) REFERENCES SUSCRIPCIONES(id_suscripcion) ON DELETE CASCADE
```
### Unidades declarativas

Esta carpeta no declara clases propias. Sus tablas, configuración y restricciones constituyen el diseño del componente; no crear clases ficticias.

### Recursos y archivos de soporte

- [`src/database/database.sql`](../src/database/database.sql).
- [`src/database/migrations/001_solicitudes_contacto.sql`](../src/database/migrations/001_solicitudes_contacto.sql).
- [`src/database/migrations/002_contrasena_inicial.sql`](../src/database/migrations/002_contrasena_inicial.sql).
- [`src/database/migrations/003_roles.sql`](../src/database/migrations/003_roles.sql).
- [`src/database/migrations/004_perfil_roles.sql`](../src/database/migrations/004_perfil_roles.sql).
- [`src/database/migrations/005_temperatura.sql`](../src/database/migrations/005_temperatura.sql).
- [`src/database/migrations/006_temperatura_gps_obligatorio.sql`](../src/database/migrations/006_temperatura_gps_obligatorio.sql).
- [`src/database/migrations/007_soporte.sql`](../src/database/migrations/007_soporte.sql).
- [`src/database/migrations/008_paneles_rutas.sql`](../src/database/migrations/008_paneles_rutas.sql).
- [`src/database/migrations/009_inventario_organizacion.sql`](../src/database/migrations/009_inventario_organizacion.sql).
- [`src/database/migrations/010_organizaciones_sin_estado.sql`](../src/database/migrations/010_organizaciones_sin_estado.sql).
- [`src/database/migrations/011_reconciliar_cupos.sql`](../src/database/migrations/011_reconciliar_cupos.sql).
- [`src/database/migrations/012_normalizar_correlativos.sql`](../src/database/migrations/012_normalizar_correlativos.sql).
- [`src/database/migrations/013_suscripciones.sql`](../src/database/migrations/013_suscripciones.sql).
- [`src/database/migrations/014_suscripciones_mensuales.sql`](../src/database/migrations/014_suscripciones_mensuales.sql).

## Aclaraciones del Diseño

Los contratos de clase se interpretan con las invariantes del componente descritas al comienzo. Los auxiliares privados se mantienen encapsulados; los callbacks y adaptadores de plataforma completan los flujos públicos. Los nombres de tipos de plataforma se mantienen para enlazar adaptadores sin inventar entidades. Las bibliotecas externas se consumen mediante su API pública.

Los ejemplos de Sprint 0 aportan la estructura documental; no sustituyen las firmas ni las reglas actuales del Sprint 3. La implementación remota del sprint anterior se contrasta con los archivos actuales, excluyendo inventarios de funciones minificadas de terceros.

## Reglas Generales

- Lenguaje objetivo: SQL para MySQL/MariaDB.
- Ubicación de implementación: `src/database/`.
- Mantener la separación de responsabilidades y los contratos entre carpetas. Helpers privados mínimos; no ampliar la API pública sin modificar antes este diseño.
- Conservar cabeceras, autoría y contratos de entradas, salida y descripción. No modificar código de terceros para imponer documentación propia.
- No exponer estado privado en pruebas ni introducir credenciales, cuentas maestras, coordenadas personales o respuestas de éxito ficticias.
- Documentar el propietario del estado mutable: hilo de UI, ejecutor de captura/cola, petición HTTP o transacción de persistencia. No declarar seguridad entre hilos sin el mecanismo que la garantiza.
- Probar comportamiento público, errores, límites y aislamiento. Informar por separado compilación, pruebas ejecutadas, omitidas y ensayos físicos pendientes.
- Diferenciar HU del Sprint 3 de adelantos HU-06, HU-08, HU-12 y HU-13 del Sprint 4 según README. No convertir planes de carcasa en funcionalidades existentes. La suscripción anual (pago simulado, facturas y avisos) sí está implementada en PAGOS, SUSCRIPCIONES, FACTURAS y AVISOS_SUSCRIPCION.

### Referencias

- [Prompt de generación SDD](prompts/database_prompt.md).
- [README y validación](../README.md).
- [Formato de referencia del Sprint 0](https://github.com/FlyxCSS/Sprint-0-Biometria-Fabian/tree/master/doc).
- [Diseños del sprint anterior](https://github.com/FlyxCSS/Biometria-Equipo2/tree/master/doc).
