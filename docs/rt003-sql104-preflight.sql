-- SOLO LECTURA: ejecutar después de aplicar y verificar SQL 103 y antes del 104.
SELECT VERSION() AS version_servidor;
SELECT 'Tablas padre InnoDB' AS control,COUNT(*) AS resultado,8 AS esperado
FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND ENGINE='InnoDB'
AND TABLE_NAME IN ('advance_reversal_plans','sales','users','sale_items','advance_dispatches','advance_dispatch_items','advance_dispatch_units','stock_movements')
UNION ALL
SELECT 'Columnas FK BIGINT UNSIGNED',COUNT(*),25 FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND DATA_TYPE='bigint' AND COLUMN_TYPE LIKE '%unsigned%'
AND ((TABLE_NAME='advance_reversal_plans' AND COLUMN_NAME IN ('business_id','id','sale_id'))
 OR (TABLE_NAME='sales' AND COLUMN_NAME IN ('business_id','id'))
 OR (TABLE_NAME='users' AND COLUMN_NAME IN ('business_id','id'))
 OR (TABLE_NAME='sale_items' AND COLUMN_NAME IN ('sale_id','id','product_id'))
 OR (TABLE_NAME='advance_dispatches' AND COLUMN_NAME IN ('business_id','sale_id','id'))
 OR (TABLE_NAME='advance_dispatch_items' AND COLUMN_NAME IN ('business_id','dispatch_id','product_id','sale_item_id'))
 OR (TABLE_NAME='advance_dispatch_units' AND COLUMN_NAME IN ('business_id','dispatch_id','product_id','unit_id'))
 OR (TABLE_NAME='stock_movements' AND COLUMN_NAME IN ('business_id','sale_id','product_id','id')))
UNION ALL
SELECT 'Tablas SQL 104 existentes',COUNT(*),0 FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('advance_reversal_executions','advance_reversal_execution_items','advance_reversal_execution_units')
UNION ALL
SELECT 'Índices nuevos ya existentes (primera instalación)',COUNT(DISTINCT TABLE_NAME,INDEX_NAME),0 FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND INDEX_NAME LIKE 'uq_adv104_%';
-- Si algún nombre de índice ya existe, revisar su definición antes de reanudar.
SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columnas
FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND INDEX_NAME LIKE 'uq_adv104_%'
GROUP BY TABLE_NAME,INDEX_NAME,NON_UNIQUE;
