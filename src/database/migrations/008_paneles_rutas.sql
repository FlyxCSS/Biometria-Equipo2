-- SENDA · Equipo 2 · 09/12/2026. Añade rutas reales; no borra tablas ni histórico.
CREATE TABLE IF NOT EXISTS RUTAS (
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
