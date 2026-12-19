-- Solo lectura; ejecutar únicamente después de una instalación autorizada de SQL 101.
SELECT 'Tablas creadas InnoDB' AS control, COUNT(*) AS resultado, 3 AS esperado
FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB'
AND TABLE_NAME IN ('advance_dispatches','advance_dispatch_items','advance_dispatch_units')
UNION ALL
SELECT 'Llaves foráneas', COUNT(*), 12
FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE()
AND TABLE_NAME IN ('advance_dispatches','advance_dispatch_items','advance_dispatch_units')
UNION ALL
SELECT 'Entregas iniciales', COUNT(*), 0 FROM advance_dispatches;
