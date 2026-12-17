-- DRAFT: do not deploy until transactional execution and reconciliation are complete.
USE maderas7_ttrazabilidad;
CREATE TABLE IF NOT EXISTS advance_reversal_executions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 plan_id BIGINT UNSIGNED NOT NULL,
 executed_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 snapshot_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_adv_exec_plan(plan_id),
 UNIQUE KEY uq_adv_exec_request(business_id,request_id),
 UNIQUE KEY uq_adv_exec_scope(business_id,id),
 FOREIGN KEY(business_id) REFERENCES businesses(id),
 FOREIGN KEY(plan_id) REFERENCES advance_reversal_plans(id),
 FOREIGN KEY(executed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS advance_reversal_execution_items (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 execution_id BIGINT UNSIGNED NOT NULL,
 sale_item_id BIGINT UNSIGNED NOT NULL,
 dispatch_id BIGINT UNSIGNED NULL,
 dispatch_key BIGINT UNSIGNED AS (COALESCE(dispatch_id,0)) STORED,
 cancelled_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
 returned_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
 stock_movement_id BIGINT UNSIGNED NULL,
 UNIQUE KEY uq_adv_exec_line(execution_id,sale_item_id,dispatch_key),
 UNIQUE KEY uq_adv_exec_movement(stock_movement_id),
 UNIQUE KEY uq_adv_exec_item_scope(business_id,id),
 KEY ix_adv_exec_sale_item(business_id,sale_item_id),
 FOREIGN KEY(business_id,execution_id) REFERENCES advance_reversal_executions(business_id,id),
 FOREIGN KEY(sale_item_id) REFERENCES sale_items(id),
 FOREIGN KEY(business_id,dispatch_id) REFERENCES advance_dispatches(business_id,id),
 FOREIGN KEY(stock_movement_id) REFERENCES stock_movements(id),
 CHECK ((cancelled_quantity>0 AND returned_quantity=0 AND dispatch_id IS NULL AND stock_movement_id IS NULL)
 OR (cancelled_quantity=0 AND returned_quantity>0 AND dispatch_id IS NOT NULL AND stock_movement_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS advance_reversal_execution_units (
 business_id BIGINT UNSIGNED NOT NULL,
 execution_item_id BIGINT UNSIGNED NOT NULL,
 dispatch_id BIGINT UNSIGNED NOT NULL,
 unit_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(execution_item_id,unit_id),
 UNIQUE KEY uq_adv_exec_returned_unit(dispatch_id,unit_id),
 FOREIGN KEY(business_id,execution_item_id) REFERENCES advance_reversal_execution_items(business_id,id),
 FOREIGN KEY(dispatch_id,unit_id) REFERENCES advance_dispatch_units(dispatch_id,unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
