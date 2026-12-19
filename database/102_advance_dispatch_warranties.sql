-- RT-003 / BORRADOR. Ejecutar SOLO después de la 101 y preflight revisado,
-- con respaldo y en desarrollo. El despacho continúa bloqueado.
-- Preserva las filas existentes de garantía; su nuevo ámbito es 0 (venta normal).
USE maderas7_ttrazabilidad;

CREATE TABLE IF NOT EXISTS advance_warranty_terms (
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 sale_item_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('legal','satisfaction','manufacturer') NOT NULL,
 policy_id BIGINT UNSIGNED NULL,
 offered TINYINT UNSIGNED NULL,
 duration_value INT UNSIGNED NULL,
 duration_unit ENUM('days','months','years') NULL,
 start_event ENUM('sale','receipt','installation') NOT NULL,
 terms TEXT NOT NULL,
 manufacturer_name VARCHAR(150) NULL,
 activation_status ENUM('unknown','not_required','pending') NOT NULL,
 sold_on DATE NOT NULL,
 PRIMARY KEY (business_id,sale_item_id,kind),
 KEY ix_adv_terms_sale (business_id,sale_id,sale_item_id),
 FOREIGN KEY (business_id) REFERENCES businesses(id),
 FOREIGN KEY (sale_id) REFERENCES sales(id),
 FOREIGN KEY (sale_item_id) REFERENCES sale_items(id),
 FOREIGN KEY (policy_id) REFERENCES warranty_policies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Identificar el índice antiguo por sus COLUMNAS exactas, no asumir su nombre.
-- Solo se admite una coincidencia completa; cualquier otro esquema requiere revisión.
SET @legacy_warranty_index = NULL;
SET @legacy_warranty_columns = NULL;
SELECT IF(COUNT(*)=1,MIN(INDEX_NAME),NULL),IF(COUNT(*)=1,MIN(index_columns),NULL)
INTO @legacy_warranty_index,@legacy_warranty_columns
FROM (
 SELECT INDEX_NAME,
 GROUP_CONCAT(CONCAT('`',COLUMN_NAME,'`') ORDER BY SEQ_IN_INDEX) AS index_columns
 FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages'
 AND NON_UNIQUE=0 AND INDEX_NAME<>'PRIMARY'
 GROUP BY INDEX_NAME
 HAVING SUM(SUB_PART IS NOT NULL)=0 AND
 GROUP_CONCAT(COLUMN_NAME ORDER BY COLUMN_NAME) IN
 ('business_id,kind,sale_item_id,unit_key','kind,sale_item_id,unit_key')
) candidate;

-- La creación y sustitución del índice se hace en un único ALTER.
-- Si no hay una coincidencia inequívoca, la sentencia falla deliberadamente.
SET @warranty_ddl = IF(@legacy_warranty_index IS NULL,
 'SELECT * FROM RT003_PREFLIGHT_FAILED_STOP_SQL102',
 CONCAT('ALTER TABLE sale_warranty_coverages ',
 'ADD COLUMN advance_dispatch_id BIGINT UNSIGNED NULL, ',
 'ADD COLUMN advance_dispatch_key BIGINT UNSIGNED AS (COALESCE(advance_dispatch_id,0)) STORED, ',
 'ADD COLUMN covered_quantity DECIMAL(14,3) NULL, ',
 'ADD COLUMN delivered_on DATE NULL, ',
 'ADD UNIQUE KEY uq_warranty_delivery_scope (',@legacy_warranty_columns,',advance_dispatch_key), ',
 'DROP INDEX `',REPLACE(@legacy_warranty_index,'`','``'),'`, ',
 'ADD CONSTRAINT fk_warranty_advance_dispatch FOREIGN KEY (business_id,advance_dispatch_id) REFERENCES advance_dispatches(business_id,id), ',
 'ADD CONSTRAINT chk_warranty_advance_scope CHECK ((advance_dispatch_id IS NULL AND covered_quantity IS NULL AND delivered_on IS NULL) OR (advance_dispatch_id IS NOT NULL AND covered_quantity > 0 AND covered_quantity IS NOT NULL AND delivered_on IS NOT NULL))'));
PREPARE rt003_warranty_stmt FROM @warranty_ddl;
EXECUTE rt003_warranty_stmt;
DEALLOCATE PREPARE rt003_warranty_stmt;
-- No ejecutar nuevamente si el ALTER ya se realizó.
