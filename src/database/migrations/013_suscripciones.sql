-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- SENDA · Equipo 2 · 11/12/2026. Suscripciones anuales, pagos simulados, facturas y avisos de vencimiento.
-- Idempotente: solo crea tablas nuevas; no modifica ni borra datos existentes.
CREATE TABLE IF NOT EXISTS PAGOS (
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

CREATE TABLE IF NOT EXISTS SUSCRIPCIONES (
 id_suscripcion INT PRIMARY KEY AUTO_INCREMENT,
 id_organizacion INT NOT NULL,
 id_pago INT NOT NULL UNIQUE,
 pack INT NOT NULL,
 inicio DATE NOT NULL,
 vencimiento DATE NOT NULL,
 creada_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
 KEY suscripciones_organizacion(id_organizacion, vencimiento),
 FOREIGN KEY(id_organizacion) REFERENCES ORGANIZACIONES(id_organizacion) ON DELETE CASCADE,
 FOREIGN KEY(id_pago) REFERENCES PAGOS(id_pago) ON DELETE CASCADE,
 CHECK(vencimiento > inicio)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS FACTURAS (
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
CREATE TABLE IF NOT EXISTS AVISOS_SUSCRIPCION (
 id_suscripcion INT NOT NULL,
 dias INT NOT NULL,
 enviado_en DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
 PRIMARY KEY(id_suscripcion, dias),
 FOREIGN KEY(id_suscripcion) REFERENCES SUSCRIPCIONES(id_suscripcion) ON DELETE CASCADE
) ENGINE=InnoDB;
