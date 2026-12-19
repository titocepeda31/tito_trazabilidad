-- Solo lectura. Seleccionar maderas7_ttrazabilidad en phpMyAdmin.
-- Comparar ambas columnas. Si existe cualquier diferencia, NO ejecutar SQL 101.
SELECT DATABASE() AS base_actual;
SELECT 'Tablas padre InnoDB' AS control, COUNT(*) AS resultado, 15 AS esperado
FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB'
AND TABLE_NAME IN ('businesses','serial_reservations','sales','warehouses','users',
 'dte_sale_test_attempts','sale_items','products','stock_movements','serial_units',
 'serial_reservation_items','warehouse_stocks','serial_sale_units','serial_unit_events','serial_product_controls')
UNION ALL
SELECT 'PK compatibles BIGINT UNSIGNED', COUNT(*), 10
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
AND COLUMN_NAME='id' AND DATA_TYPE='bigint' AND COLUMN_TYPE LIKE '%unsigned%'
AND COLUMN_KEY='PRI' AND TABLE_NAME IN ('businesses','serial_reservations','sales','warehouses',
 'users','dte_sale_test_attempts','sale_items','products','stock_movements','serial_units')
UNION ALL
SELECT 'Columnas de saldo de reserva', COUNT(*), 2
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
AND TABLE_NAME='serial_reservation_items' AND COLUMN_NAME IN ('quantity','dispatched_quantity')
AND DATA_TYPE='decimal' AND NUMERIC_SCALE=3
UNION ALL
SELECT 'Tablas nuevas existentes', COUNT(*), 0
FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
AND TABLE_NAME IN ('advance_dispatches','advance_dispatch_items','advance_dispatch_units');

-- Inspeccionar también índices y triggers de stock antes de pruebas transaccionales.
SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING, ACTION_STATEMENT
FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()
AND EVENT_OBJECT_TABLE IN ('products','warehouse_stocks','stock_movements');
