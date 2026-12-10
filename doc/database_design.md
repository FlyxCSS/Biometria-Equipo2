# Diseño de database

Revisión: 10/12/2026 · Sprint 3, con adelantos del Sprint 4.

## Diseño del componente

El esquema canónico está en database.sql; migrations contiene actualizaciones incrementales. No importar el esquema completo sobre una instalación existente. El dominio usa claves y relaciones compuestas para impedir cruzar cuenta, parque y organización. Las fichas siguientes muestran las declaraciones efectivas del esquema y de las tablas añadidas por migraciones.

**Contratos:** ORGANIZACIONES guarda contacto y pack; sin estado propio. PARQUES guarda cupo. LLAVEROS pertenece siempre a organización y admite parque NULL para inventario pendiente; id_usuario único conserva vínculo 1:1. El estado del dispositivo no es el estado de la cuenta. MEDICIONES conserva lectura tipada y GPS; RUTAS conserva puntos/segmentos JSON y clave de reintento por usuario. El borrado definitivo es explícito y transaccional desde el negocio, sin desactivar las claves foráneas.

**Migraciones recientes:** 007 consultas; 008 rutas; 009 parque nullable en inventario; 010 elimina estado de organización; 011 reconcilia cupos existentes reutilizando inventario libre antes de crear déficit; 012 normaliza códigos decimales sin uso de la primera reconciliación MariaDB. La 011 ya convierte explícitamente a entero al formar S-numérico. Revisar estado y destino antes de aplicar DDL o reconciliación. `gestionar.php actualizar-paneles` prepara rutas/campo heredado y elimina la columna obsoleta si existe; no sustituye la importación explícita de 011 cuando se necesite reconciliar inventario antiguo.

`USUARIOS.eliminado_en` permanece por compatibilidad de esquema y filtros; no significa que el botón Eliminar actual haga una baja lógica. Sesiones y enlaces usan hashes y caducidad; CORREOS_PENDIENTES es el buzón transaccional y LIMITES limita intentos. Los ensayos físicos no forman parte del esquema.

## Contratos y notación

N: natural; Z: entero; R: real; B: booleano; Text: texto; [T]: colección; Nulo: ausencia. `entrada --> operación() --> salida` describe efectos y resultado. Los tipos de plataforma conservan su nombre cuando describen un adaptador concreto. El contrato detallado de cada función figura junto a su implementación; los callbacks forman parte del flujo que los registra. No se generan operaciones ficticias a partir de bibliotecas de terceros.

## Fichas de tablas

### TABLE ORGANIZACIONES

DESCRIPTION: Entidad contratante con contacto y límite total de llaveros según pack. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_organizacion INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    llaveros_contratados INT NOT NULL,
    email_contacto VARCHAR(100) NOT NULL,
    CHECK (llaveros_contratados >= 0)
```

### TABLE PARQUES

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

### TABLE ROLES

DESCRIPTION: Catálogo cerrado de permisos: proveedor, organización, jefe de parque y trabajador. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_rol TINYINT UNSIGNED PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(60) NOT NULL,
    descripcion VARCHAR(255) NOT NULL DEFAULT ''
```

### TABLE USUARIOS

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

### TABLE LLAVEROS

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

### TABLE MEDICIONES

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
    CONSTRAINT medicion_valor CHECK ((tipo = 'O3' AND valor BETWEEN 0 AND 65535 AND valor = FLOOR(valor))
        OR (tipo = 'TEMPERATURA' AND valor BETWEEN -40 AND 50 AND ABS(valor * 100 - ROUND(valor * 100)) < 0.000001)),
    CONSTRAINT medicion_posicion CHECK (latitud IS NOT NULL AND longitud IS NOT NULL),
    CHECK (latitud BETWEEN -90 AND 90),
    CHECK (longitud BETWEEN -180 AND 180)
```

### TABLE SESIONES

DESCRIPTION: Hash de credencial de sesión con usuario y fecha de expiración. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    id_usuario INT NOT NULL,
    expira_en DATETIME(3) NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES USUARIOS(id_usuario),
    KEY sesiones_usuario (id_usuario)
```

### TABLE TOKENS_ACCESO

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

### TABLE CORREOS_PENDIENTES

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

### TABLE LIMITES

DESCRIPTION: Contadores temporales de intentos por clave derivada sin exponer direcciones de origen. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
clave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    ventana DATETIME NOT NULL,
    intentos INT NOT NULL
```

### TABLE SOLICITUDES_CONTACTO

DESCRIPTION: Solicitud del formulario público con contacto, interés comercial y mensaje. COLUMNS, PRIMARY KEY, FOREIGN KEYS y CONSTRAINTS efectivos:

```sql
id_solicitud INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    organizacion VARCHAR(100) NOT NULL,
    mensaje TEXT NOT NULL,
    recibida_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
```

### TABLE SOPORTE_HILOS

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

### TABLE SOPORTE_MENSAJES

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

### TABLE RUTAS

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

## Referencias de implementación

- [Código del componente](../src/database/).
- [README y ejecución de pruebas](../README.md).
- [Prompt del componente](prompts/database_prompt.md).
