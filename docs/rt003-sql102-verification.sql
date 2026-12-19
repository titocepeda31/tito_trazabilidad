-- Solo lectura. Comparar con el total de coberturas anterior a la migración.
SELECT 'Columnas de ámbito nuevas' AS control,COUNT(*) AS resultado,4 AS esperado
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages'
AND COLUMN_NAME IN ('advance_dispatch_id','advance_dispatch_key','covered_quantity','delivered_on')
UNION ALL
SELECT 'Índice único por entrega',COUNT(DISTINCT INDEX_NAME),1
FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages'
AND INDEX_NAME='uq_warranty_delivery_scope' AND NON_UNIQUE=0
UNION ALL
SELECT 'Tabla de condiciones',COUNT(*),1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
AND TABLE_NAME='advance_warranty_terms' AND ENGINE='InnoDB'
UNION ALL
SELECT 'Coberturas con ámbito no histórico',COUNT(*),0
FROM sale_warranty_coverages WHERE advance_dispatch_id IS NOT NULL OR advance_dispatch_key<>0;
SELECT COUNT(*) AS coberturas_despues FROM sale_warranty_coverages;
