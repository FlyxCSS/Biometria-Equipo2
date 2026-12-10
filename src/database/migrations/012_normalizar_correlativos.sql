-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- SENDA · Equipo 2 · 10/12/2026. Normaliza únicamente códigos decimales recién generados y sin uso.
START TRANSACTION;
UPDATE LLAVEROS l SET
 identificador_ble=CONCAT('S-',LPAD(CAST(CAST(SUBSTRING_INDEX(SUBSTRING(id_llavero,3),'.',1) AS UNSIGNED) AS CHAR),GREATEST(3,LENGTH(SUBSTRING_INDEX(SUBSTRING(id_llavero,3),'.',1))),'0')),
 id_llavero=CONCAT('S-',LPAD(CAST(CAST(SUBSTRING_INDEX(SUBSTRING(id_llavero,3),'.',1) AS UNSIGNED) AS CHAR),GREATEST(3,LENGTH(SUBSTRING_INDEX(SUBSTRING(id_llavero,3),'.',1))),'0'))
WHERE id_llavero REGEXP '^S-[0-9]+[.]0+$' AND identificador_ble=id_llavero AND id_usuario IS NULL
AND NOT EXISTS(SELECT 1 FROM MEDICIONES m WHERE m.id_llavero=l.id_llavero);
COMMIT;
SELECT identificador_ble,id_parque FROM LLAVEROS WHERE identificador_ble REGEXP '^S-0(7[3-9]|80)$' ORDER BY identificador_ble;
