-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- SENDA · Equipo 2 · 11/12/2026. Modalidad de pago de cada periodo: anual (por defecto) o mensual.
-- Solo añade una columna; los periodos ya pagados quedan como anuales. Ejecutar una sola vez (después de la 013).
ALTER TABLE SUSCRIPCIONES ADD COLUMN periodo VARCHAR(10) NOT NULL DEFAULT 'anual' AFTER pack, ADD CONSTRAINT suscripciones_periodo CHECK (periodo IN ('anual','mensual'));
