-- Nombre: database.sql
-- Descripción: Define el esquema canónico de organizaciones, parques, cuentas, llaveros, mediciones, credenciales y correo transaccional.
-- Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
-- Fecha: 19/11/2026 (actualizado 11/12/2026: incluye contacto, soporte, recorridos y ozono 0-500 ppb)
-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- Aportación: Evolución y validación del esquema para database sin introducir credenciales.
-- Importar en una BD vacía elegida previamente. No elimina tablas existentes.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE ORGANIZACIONES (
    id_organizacion INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    llaveros_contratados INT NOT NULL,
    email_contacto VARCHAR(100) NOT NULL,
    CHECK (llaveros_contratados >= 0)
) ENGINE=InnoDB;

CREATE TABLE PARQUES (
    id_parque INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    id_organizacion INT NOT NULL,
    cupo_llaveros INT NOT NULL,
    ubicacion VARCHAR(100),
    UNIQUE KEY parque_organizacion (id_parque, id_organizacion),
    FOREIGN KEY (id_organizacion) REFERENCES ORGANIZACIONES(id_organizacion),
    CHECK (cupo_llaveros >= 0)
) ENGINE=InnoDB;

CREATE TABLE ROLES (
    id_rol TINYINT UNSIGNED PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(60) NOT NULL,
    descripcion VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

-- Identificadores estables: 3 y 4 exigen un parque en la restricción de USUARIOS.
INSERT INTO ROLES (id_rol, codigo, nombre) VALUES
    (1, 'proveedor', 'Proveedor'), (2, 'organizacion', 'Organización'),
    (3, 'jefe_parque', 'Jefe de parque'), (4, 'trabajador', 'Trabajador');
UPDATE ROLES SET descripcion = CASE codigo
    WHEN 'proveedor' THEN 'Administración del servicio y organizaciones clientes'
    WHEN 'organizacion' THEN 'Gestión de parques y responsables de la organización'
    WHEN 'jefe_parque' THEN 'Supervisión del parque y gestión de trabajadores'
    WHEN 'trabajador' THEN 'Captura de mediciones y recorridos de campo'
    ELSE descripcion END;


CREATE TABLE USUARIOS (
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
) ENGINE=InnoDB;

CREATE TABLE LLAVEROS (
    id_llavero VARCHAR(100) PRIMARY KEY,
    identificador_ble VARCHAR(100) NOT NULL UNIQUE,
    id_parque INT NULL,
    id_organizacion INT NOT NULL,
    estado BOOLEAN NOT NULL DEFAULT TRUE,
    codigo_activacion_hash VARCHAR(255),
    id_usuario INT UNIQUE,
    FOREIGN KEY (id_parque, id_organizacion) REFERENCES PARQUES(id_parque, id_organizacion),
    FOREIGN KEY (id_usuario, id_parque) REFERENCES USUARIOS(id_usuario, id_parque)
) ENGINE=InnoDB;

CREATE TABLE MEDICIONES (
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
) ENGINE=InnoDB;

CREATE TABLE SESIONES (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    id_usuario INT NOT NULL,
    expira_en DATETIME(3) NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES USUARIOS(id_usuario),
    KEY sesiones_usuario (id_usuario)
) ENGINE=InnoDB;

CREATE TABLE TOKENS_ACCESO (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    id_usuario INT NOT NULL,
    finalidad VARCHAR(20) NOT NULL,
    expira_en DATETIME(3) NOT NULL,
    usado_en DATETIME(3),
    FOREIGN KEY (id_usuario) REFERENCES USUARIOS(id_usuario),
    KEY tokens_usuario (id_usuario),
    CHECK (finalidad IN ('alta', 'recuperacion'))
) ENGINE=InnoDB;

-- Buzón transaccional: no se pierde el correo si falla el transporte después del alta.
CREATE TABLE CORREOS_PENDIENTES (
    id_correo INT PRIMARY KEY AUTO_INCREMENT,
    destinatario VARCHAR(100) NOT NULL,
    asunto VARCHAR(150) NOT NULL,
    cuerpo TEXT NOT NULL,
    enviado_en DATETIME(3),
    intentos INT NOT NULL DEFAULT 0,
    creado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB;

-- Límite por operación, IP y correo normalizado, sin almacenar estos últimos en claro.
CREATE TABLE LIMITES (
    clave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    ventana DATETIME NOT NULL,
    intentos INT NOT NULL
) ENGINE=InnoDB;

-- Formulario público de contacto (antes solo en la migración 001).
CREATE TABLE SOLICITUDES_CONTACTO (
    id_solicitud INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    organizacion VARCHAR(100) NOT NULL,
    mensaje TEXT NOT NULL,
    recibida_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Soporte técnico tipo foro: consultas y sus mensajes (antes solo en la migración 007).
CREATE TABLE SOPORTE_HILOS (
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
) ENGINE=InnoDB;
CREATE TABLE SOPORTE_MENSAJES (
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
) ENGINE=InnoDB;

-- Recorridos de los guardabosques con su trazado GPS (antes solo en la migración 008).
CREATE TABLE RUTAS (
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
) ENGINE=InnoDB;

-- Suscripciones anuales, pagos simulados, facturas y avisos (migración 013).
CREATE TABLE PAGOS (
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
) ENGINE=InnoDB;

CREATE TABLE SUSCRIPCIONES (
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
) ENGINE=InnoDB;

CREATE TABLE FACTURAS (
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
) ENGINE=InnoDB;

-- Un aviso por suscripción y umbral (30, 7 o 1 días): evita correos repetidos si la tarea se ejecuta varias veces.
CREATE TABLE AVISOS_SUSCRIPCION (
 id_suscripcion INT NOT NULL,
 dias INT NOT NULL,
 enviado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
 PRIMARY KEY(id_suscripcion, dias),
 FOREIGN KEY(id_suscripcion) REFERENCES SUSCRIPCIONES(id_suscripcion) ON DELETE CASCADE
) ENGINE=InnoDB;
