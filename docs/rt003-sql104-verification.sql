-- SOLO LECTURA: verificar después de SQL 104.
SELECT 'Tablas SQL 104 InnoDB' AS control,COUNT(*) AS resultado,3 AS esperado FROM information_schema.TABLES
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND ENGINE='InnoDB'
AND TABLE_NAME IN ('advance_reversal_executions','advance_reversal_execution_items','advance_reversal_execution_units')
UNION ALL
SELECT 'Llaves foráneas SQL 104',COUNT(*),10 FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA='maderas7_ttrazabilidad'
AND TABLE_NAME IN ('advance_reversal_executions','advance_reversal_execution_items','advance_reversal_execution_units')
UNION ALL
SELECT 'Índices padre exactos',COUNT(*),8 FROM (
 SELECT TABLE_NAME,INDEX_NAME,GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND NON_UNIQUE=0 AND INDEX_NAME LIKE 'uq_adv104_%'
 GROUP BY TABLE_NAME,INDEX_NAME
 HAVING (TABLE_NAME='advance_reversal_plans' AND INDEX_NAME='uq_adv104_plan_scope' AND cols='business_id,id,sale_id')
 OR (TABLE_NAME='sales' AND INDEX_NAME='uq_adv104_sale_scope' AND cols='business_id,id')
 OR (TABLE_NAME='users' AND INDEX_NAME='uq_adv104_actor_scope' AND cols='business_id,id')
 OR (TABLE_NAME='sale_items' AND INDEX_NAME='uq_adv104_sale_item_scope' AND cols='sale_id,id,product_id')
 OR (TABLE_NAME='advance_dispatches' AND INDEX_NAME='uq_adv104_dispatch_scope' AND cols='business_id,sale_id,id')
 OR (TABLE_NAME='advance_dispatch_items' AND INDEX_NAME='uq_adv104_dispatch_item_scope' AND cols='business_id,dispatch_id,product_id,sale_item_id')
 OR (TABLE_NAME='advance_dispatch_units' AND INDEX_NAME='uq_adv104_dispatch_unit_scope' AND cols='business_id,dispatch_id,product_id,unit_id')
 OR (TABLE_NAME='stock_movements' AND INDEX_NAME='uq_adv104_movement_scope' AND cols='business_id,sale_id,product_id,id')
) ix
UNION ALL
SELECT 'Índices únicos anti duplicado',COUNT(DISTINCT INDEX_NAME),5 FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND NON_UNIQUE=0 AND INDEX_NAME IN ('uq_adv_exec_plan','uq_adv_exec_request','uq_adv_exec_line','uq_adv_exec_movement','uq_adv_exec_returned_unit');
