SELECT 'Tablas padre' AS control,COUNT(*) AS resultado,2 AS esperado FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND ENGINE='InnoDB' AND TABLE_NAME IN ('businesses','products')
UNION ALL
SELECT 'Tipos compatibles' AS control,COUNT(*) AS resultado,2 AS esperado FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND DATA_TYPE='bigint' AND COLUMN_TYPE LIKE '%unsigned%' AND ((TABLE_NAME='businesses' AND COLUMN_NAME='id' AND COLUMN_KEY='PRI') OR (TABLE_NAME='products' AND COLUMN_NAME='business_id'))
UNION ALL
SELECT 'Familias existentes' AS control,COUNT(*) AS resultado,0 AS esperado FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='product_categories'
UNION ALL
SELECT 'Columna existente' AS control,COUNT(*) AS resultado,0 AS esperado FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='products' AND COLUMN_NAME='category_id';
