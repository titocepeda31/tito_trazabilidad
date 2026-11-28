-- Ejecutar SOLO si 043 devolvió nueva_proteccion=1 y ambas columnas admiten NULL.
-- Con respaldo y sin operaciones. Retira solo el bloqueo antiguo de ventas.
DROP TRIGGER IF EXISTS maderas7_ttrazabilidad.tito_uf_sale_require_snapshot;
SELECT COUNT(*) AS protecciones_instaladas FROM information_schema.TRIGGERS
 WHERE TRIGGER_SCHEMA='maderas7_ttrazabilidad' AND TRIGGER_NAME IN ('tito_uf_sale_require_commercial_snapshot','tito_uf_catalog_block_legacy_update','tito_uf_quote_require_snapshot','tito_uf_quote_require_sale_snapshot');
