-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- SENDA · Equipo 2 · 10/12/2026. El estado pertenece a cada cuenta, no a la organización.
SET @senda_estado=(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ORGANIZACIONES' AND COLUMN_NAME='estado');
SET @senda_ddl=IF(@senda_estado>0,'ALTER TABLE ORGANIZACIONES DROP COLUMN estado','SELECT 1');
PREPARE senda_migracion FROM @senda_ddl;
EXECUTE senda_migracion;
DEALLOCATE PREPARE senda_migracion;
