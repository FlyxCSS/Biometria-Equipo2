-- Autores: Fabián Andrés Useche Rivera; Élia Garcia Pons; Judith Civico Aporta; Julia Valen de Oliveira; Soufiane Belfquih El Khalfi
-- SENDA · Equipo 2 · 10/12/2026. Reconciliación de cupos existentes sin duplicados.
START TRANSACTION;
SELECT id_rol FROM ROLES WHERE codigo='proveedor' FOR UPDATE;
CREATE TEMPORARY TABLE senda_necesidades AS
SELECT d.*,COALESCE(SUM(faltan) OVER(PARTITION BY id_organizacion ORDER BY id_parque ROWS BETWEEN UNBOUNDED PRECEDING AND 1 PRECEDING),0) anteriores FROM (
 SELECT p.id_parque,p.id_organizacion,GREATEST(0,p.cupo_llaveros-COUNT(l.id_llavero)) faltan
 FROM PARQUES p LEFT JOIN LLAVEROS l ON l.id_parque=p.id_parque
 GROUP BY p.id_parque,p.id_organizacion,p.cupo_llaveros
) d;
CREATE TEMPORARY TABLE senda_libres AS
SELECT id_llavero,id_organizacion,ROW_NUMBER() OVER(PARTITION BY id_organizacion ORDER BY CASE WHEN identificador_ble REGEXP '^S-[0-9]+$' THEN CAST(SUBSTRING(identificador_ble,3) AS UNSIGNED) ELSE 2147483647 END,id_llavero) posicion
FROM LLAVEROS WHERE id_parque IS NULL AND estado=1;
UPDATE LLAVEROS l JOIN senda_libres f USING(id_llavero) JOIN senda_necesidades n ON n.id_organizacion=f.id_organizacion AND f.posicion>n.anteriores AND f.posicion<=n.anteriores+n.faltan SET l.id_parque=n.id_parque;
SET @senda_max=(SELECT COALESCE(MAX(numero),0) FROM (SELECT CAST(SUBSTRING(identificador_ble,3) AS UNSIGNED) numero FROM LLAVEROS WHERE identificador_ble REGEXP '^S-[0-9]+$' UNION ALL SELECT CAST(SUBSTRING(id_llavero,3) AS UNSIGNED) FROM LLAVEROS WHERE id_llavero REGEXP '^S-[0-9]+$') codigos);
CREATE TEMPORARY TABLE senda_nuevos AS
SELECT d.id_parque,d.id_organizacion,ROW_NUMBER() OVER(ORDER BY d.id_parque,n.numero) correlativo FROM (
 SELECT p.id_parque,p.id_organizacion,GREATEST(0,p.cupo_llaveros-COUNT(l.id_llavero)) faltan
 FROM PARQUES p LEFT JOIN LLAVEROS l ON l.id_parque=p.id_parque
 GROUP BY p.id_parque,p.id_organizacion,p.cupo_llaveros
) d JOIN (SELECT a.n+10*b.n+1 numero FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4) b) n ON n.numero<=d.faltan;
INSERT INTO LLAVEROS(id_llavero,identificador_ble,id_organizacion,id_parque)
SELECT CONCAT('S-',LPAD(CAST(@senda_max+correlativo AS UNSIGNED),GREATEST(3,LENGTH(CAST(@senda_max+correlativo AS UNSIGNED))),'0')),CONCAT('S-',LPAD(CAST(@senda_max+correlativo AS UNSIGNED),GREATEST(3,LENGTH(CAST(@senda_max+correlativo AS UNSIGNED))),'0')),id_organizacion,id_parque FROM senda_nuevos;
DROP TEMPORARY TABLE senda_nuevos,senda_libres,senda_necesidades;
COMMIT;
SELECT p.nombre,p.cupo_llaveros,COUNT(l.id_llavero) registrados FROM PARQUES p LEFT JOIN LLAVEROS l USING(id_parque) GROUP BY p.id_parque,p.nombre,p.cupo_llaveros;
