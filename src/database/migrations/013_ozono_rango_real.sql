-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- SENDA · Equipo 2 · 11/12/2026. El ozono ambiental real está entre 0 y 500 ppb; un valor mayor es un error
-- del sensor o una prueba. Borra esas lecturas imposibles (falseaban medias y estadísticas) y limita la tabla.
-- ATENCIÓN: borra datos. Revisa primero cuántas lecturas hay con la consulta de la primera línea.
SELECT COUNT(*) AS lecturas_imposibles, MAX(valor) AS maximo FROM MEDICIONES WHERE tipo = 'O3' AND valor > 500;
START TRANSACTION;
DELETE FROM MEDICIONES WHERE tipo = 'O3' AND valor > 500;
COMMIT;
ALTER TABLE MEDICIONES DROP CONSTRAINT medicion_valor;
ALTER TABLE MEDICIONES ADD CONSTRAINT medicion_valor CHECK ((tipo = 'O3' AND valor BETWEEN 0 AND 500 AND valor = FLOOR(valor))
    OR (tipo = 'TEMPERATURA' AND valor BETWEEN -40 AND 50 AND ABS(valor * 100 - ROUND(valor * 100)) < 0.000001));
