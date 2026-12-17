-- Solo lectura. Ejecutar después de verificar SQL 101, antes de SQL 102.
SELECT DATABASE() AS base_actual;
SELECT 'Tablas requeridas InnoDB' AS control, COUNT(*) AS resultado, 11 AS esperado
FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB'
AND TABLE_NAME IN ('businesses','sales','sale_items','warranty_policies','sale_warranty_coverages',
 'warranty_suspensions','warranty_coverage_events','advance_dispatches','advance_dispatch_items','advance_dispatch_units','serial_sale_snapshots')
UNION ALL
SELECT 'PK compatibles BIGINT UNSIGNED',COUNT(*),4
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME='id'
AND COLUMN_TYPE LIKE 'bigint%unsigned%' AND COLUMN_KEY='PRI'
AND TABLE_NAME IN ('businesses','sales','sale_items','warranty_policies')
UNION ALL
SELECT 'Columnas nuevas de coberturas existentes',COUNT(*),0
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages'
AND COLUMN_NAME IN ('advance_dispatch_id','advance_dispatch_key','covered_quantity','delivered_on')
UNION ALL
SELECT 'Tabla de condiciones nueva existente',COUNT(*),0 FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='advance_warranty_terms';
SELECT INDEX_NAME, NON_UNIQUE,GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS index_columns,
 SUM(SUB_PART IS NOT NULL) AS partial_columns
FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages'
GROUP BY INDEX_NAME,NON_UNIQUE ORDER BY NON_UNIQUE,INDEX_NAME;
-- Revisar todos los índices; exactamente uno debe corresponder al ámbito histórico
-- (business_id opcional, sale_item_id, unit_key, kind). Si hay índices adicionales
-- que limiten el mismo ámbito, revisar SQL 102 antes de instalar.
SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages'
ORDER BY ORDINAL_POSITION;
SELECT COUNT(*) AS coberturas_antes FROM sale_warranty_coverages;
