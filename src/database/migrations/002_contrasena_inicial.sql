-- Nombre: 002_contrasena_inicial.sql
-- Descripción: Añade el estado de cambio inicial de contraseña sin sustituir hashes de cuentas existentes.
-- Copyright: (c) 2026 Equipo 2 - SENDA / OZORA.
-- Fecha: 19/11/2026
-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- Aportación: Evolución y validación del esquema para 002_contrasena_inicial sin introducir credenciales.
ALTER TABLE USUARIOS ADD COLUMN debe_cambiar_contrasena BOOLEAN NOT NULL DEFAULT FALSE AFTER password_hash;
