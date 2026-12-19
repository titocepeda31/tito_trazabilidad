-- SOLO LECTURA. Ejecutar después de instalar SQL 103, antes de usar el registro.
SELECT 'Tabla SQL 103 InnoDB' AS control,COUNT(*) AS resultado,1 AS esperado
FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='advance_reversal_plans' AND ENGINE='InnoDB'
UNION ALL
SELECT 'Columnas del registro',COUNT(*),11 FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='advance_reversal_plans'
AND COLUMN_NAME IN ('id','business_id','sale_id','reservation_id','created_by','request_id','payload_sha256','snapshot_json','snapshot_sha256','reason','created_at')
UNION ALL
SELECT 'Llaves foráneas SQL 103',COUNT(*),4 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA='maderas7_ttrazabilidad'
AND TABLE_NAME='advance_reversal_plans' AND REFERENCED_TABLE_SCHEMA='maderas7_ttrazabilidad'
AND ((COLUMN_NAME='business_id' AND REFERENCED_TABLE_NAME='businesses') OR (COLUMN_NAME='sale_id' AND REFERENCED_TABLE_NAME='sales') OR (COLUMN_NAME='reservation_id' AND REFERENCED_TABLE_NAME='serial_reservations') OR (COLUMN_NAME='created_by' AND REFERENCED_TABLE_NAME='users')) AND REFERENCED_COLUMN_NAME='id'
UNION ALL
SELECT 'Índice único empresa y solicitud',COUNT(*),1 FROM (
 SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad'
 AND TABLE_NAME='advance_reversal_plans' AND NON_UNIQUE=0 GROUP BY INDEX_NAME
 HAVING GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)='business_id,request_id'
) ix;
