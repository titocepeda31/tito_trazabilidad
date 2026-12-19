-- RT003: DRAFT until operational integration and server preflight are complete.
-- Requires SQL 101 and 103. Run only after a backup; DDL is not transactional.
USE maderas7_ttrazabilidad;

-- Add deterministic unique parent keys for composite FK constraints. An
-- existing index with the same name must have the exact expected definition.
-- These are additive indexes, not changes to original sale/dispatch quantities.
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='advance_reversal_plans' AND INDEX_NAME='uq_adv104_plan_scope'),
 'SELECT ''uq_adv104_plan_scope already exists''', 'ALTER TABLE advance_reversal_plans ADD UNIQUE KEY uq_adv104_plan_scope(business_id,id,sale_id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;

SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='sales' AND INDEX_NAME='uq_adv104_sale_scope'),
 'SELECT ''uq_adv104_sale_scope already exists''', 'ALTER TABLE sales ADD UNIQUE KEY uq_adv104_sale_scope(business_id,id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;

SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='users' AND INDEX_NAME='uq_adv104_actor_scope'),
 'SELECT ''uq_adv104_actor_scope already exists''', 'ALTER TABLE users ADD UNIQUE KEY uq_adv104_actor_scope(business_id,id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;

SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='sale_items' AND INDEX_NAME='uq_adv104_sale_item_scope'),
 'SELECT ''uq_adv104_sale_item_scope already exists''', 'ALTER TABLE sale_items ADD UNIQUE KEY uq_adv104_sale_item_scope(sale_id,id,product_id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;

SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='advance_dispatches' AND INDEX_NAME='uq_adv104_dispatch_scope'),
 'SELECT ''uq_adv104_dispatch_scope already exists''', 'ALTER TABLE advance_dispatches ADD UNIQUE KEY uq_adv104_dispatch_scope(business_id,sale_id,id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;

SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='advance_dispatch_items' AND INDEX_NAME='uq_adv104_dispatch_item_scope'),
 'SELECT ''uq_adv104_dispatch_item_scope already exists''', 'ALTER TABLE advance_dispatch_items ADD UNIQUE KEY uq_adv104_dispatch_item_scope(business_id,dispatch_id,product_id,sale_item_id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;

SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='advance_dispatch_units' AND INDEX_NAME='uq_adv104_dispatch_unit_scope'),
 'SELECT ''uq_adv104_dispatch_unit_scope already exists''', 'ALTER TABLE advance_dispatch_units ADD UNIQUE KEY uq_adv104_dispatch_unit_scope(business_id,dispatch_id,product_id,unit_id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;

SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='stock_movements' AND INDEX_NAME='uq_adv104_movement_scope'),
 'SELECT ''uq_adv104_movement_scope already exists''', 'ALTER TABLE stock_movements ADD UNIQUE KEY uq_adv104_movement_scope(business_id,sale_id,product_id,id)');
PREPARE adv104 FROM @q; EXECUTE adv104; DEALLOCATE PREPARE adv104;
SET @q = NULL;

CREATE TABLE IF NOT EXISTS advance_reversal_executions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 plan_id BIGINT UNSIGNED NOT NULL,
 executed_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 snapshot_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_adv_exec_plan(plan_id),
 UNIQUE KEY uq_adv_exec_request(business_id,request_id),
 UNIQUE KEY uq_adv_exec_scope(business_id,id,sale_id),
 CONSTRAINT fk_adv_exec_sale FOREIGN KEY(business_id,sale_id) REFERENCES sales(business_id,id),
 CONSTRAINT fk_adv_exec_plan FOREIGN KEY(business_id,plan_id,sale_id) REFERENCES advance_reversal_plans(business_id,id,sale_id),
 CONSTRAINT fk_adv_exec_actor FOREIGN KEY(business_id,executed_by) REFERENCES users(business_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advance_reversal_execution_items (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 execution_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 sale_item_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 dispatch_id BIGINT UNSIGNED NULL,
 dispatch_key BIGINT UNSIGNED AS (COALESCE(dispatch_id,0)) STORED,
 cancelled_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
 returned_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
 stock_movement_id BIGINT UNSIGNED NULL,
 UNIQUE KEY uq_adv_exec_line(execution_id,sale_item_id,dispatch_key),
 UNIQUE KEY uq_adv_exec_movement(stock_movement_id),
 UNIQUE KEY uq_adv_exec_item_scope(business_id,id,dispatch_id,product_id),
 KEY ix_adv_exec_sale_item(business_id,sale_item_id),
 CONSTRAINT fk_adv_exec_item_header FOREIGN KEY(business_id,execution_id,sale_id) REFERENCES advance_reversal_executions(business_id,id,sale_id),
 CONSTRAINT fk_adv_exec_item_sale FOREIGN KEY(sale_id,sale_item_id,product_id) REFERENCES sale_items(sale_id,id,product_id),
 CONSTRAINT fk_adv_exec_item_dispatch FOREIGN KEY(business_id,sale_id,dispatch_id) REFERENCES advance_dispatches(business_id,sale_id,id),
 CONSTRAINT fk_adv_exec_dispatch_line FOREIGN KEY(business_id,dispatch_id,product_id,sale_item_id) REFERENCES advance_dispatch_items(business_id,dispatch_id,product_id,sale_item_id),
 CONSTRAINT fk_adv_exec_stock_move FOREIGN KEY(business_id,sale_id,product_id,stock_movement_id) REFERENCES stock_movements(business_id,sale_id,product_id,id),
 CONSTRAINT ck_adv_exec_item_kind CHECK ((cancelled_quantity>0 AND returned_quantity=0 AND dispatch_id IS NULL AND stock_movement_id IS NULL)
 OR (cancelled_quantity=0 AND returned_quantity>0 AND dispatch_id IS NOT NULL AND dispatch_id>0 AND stock_movement_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advance_reversal_execution_units (
 business_id BIGINT UNSIGNED NOT NULL,
 execution_item_id BIGINT UNSIGNED NOT NULL,
 dispatch_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 unit_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(execution_item_id,unit_id),
 UNIQUE KEY uq_adv_exec_returned_unit(dispatch_id,unit_id),
 CONSTRAINT fk_adv_exec_unit_item FOREIGN KEY(business_id,execution_item_id,dispatch_id,product_id) REFERENCES advance_reversal_execution_items(business_id,id,dispatch_id,product_id),
 CONSTRAINT fk_adv_exec_unit_dispatch FOREIGN KEY(business_id,dispatch_id,product_id,unit_id) REFERENCES advance_dispatch_units(business_id,dispatch_id,product_id,unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
