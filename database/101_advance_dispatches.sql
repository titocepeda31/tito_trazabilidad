-- RT-003: historial persistente de entregas de una venta anticipada.
-- BORRADOR PARA REVISIÓN. No instalar hasta verificar el preflight y el respaldo.
-- No habilita la confirmación de despacho ni emisión DTE; no altera stock existente.
USE maderas7_ttrazabilidad;

CREATE TABLE IF NOT EXISTS advance_dispatches (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 reservation_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 test_invoice_attempt_id BIGINT UNSIGNED NOT NULL,
 test_invoice_folio BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 completes_commitment TINYINT UNSIGNED NOT NULL DEFAULT 0,
 guide_snapshot_json MEDIUMTEXT NULL,
 guide_snapshot_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 guide_request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 guide_payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 guide_created_by BIGINT UNSIGNED NULL,
 guide_created_at DATETIME NULL,
 UNIQUE KEY uq_adv_guide_request (business_id,guide_request_id),
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_adv_dispatch_request (business_id,request_id),
 UNIQUE KEY uq_adv_dispatch_tenant (business_id,id),
 KEY ix_adv_dispatch_reservation (business_id,reservation_id,id),
 KEY ix_adv_dispatch_sale (business_id,sale_id,id),
 FOREIGN KEY (business_id) REFERENCES businesses(id),
 FOREIGN KEY (reservation_id) REFERENCES serial_reservations(id),
 FOREIGN KEY (sale_id) REFERENCES sales(id),
 FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
 FOREIGN KEY (created_by) REFERENCES users(id),
 FOREIGN KEY (test_invoice_attempt_id) REFERENCES dte_sale_test_attempts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advance_dispatch_items (
 dispatch_id BIGINT UNSIGNED NOT NULL,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_item_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 stock_movement_id BIGINT UNSIGNED NOT NULL,
 quantity DECIMAL(14,3) NOT NULL,
 pending_after DECIMAL(14,3) NOT NULL,
 serial_control TINYINT UNSIGNED NOT NULL,
 known_net_cost_clp BIGINT UNSIGNED NULL,
 PRIMARY KEY (dispatch_id,product_id),
 UNIQUE KEY uq_adv_dispatch_line_tenant (business_id,dispatch_id,product_id),
 UNIQUE KEY uq_adv_dispatch_movement (stock_movement_id),
 FOREIGN KEY (business_id,dispatch_id) REFERENCES advance_dispatches(business_id,id),
 FOREIGN KEY (sale_item_id) REFERENCES sale_items(id),
 FOREIGN KEY (product_id) REFERENCES products(id),
 FOREIGN KEY (stock_movement_id) REFERENCES stock_movements(id),
 CHECK (quantity > 0 AND pending_after >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS advance_dispatch_units (
 dispatch_id BIGINT UNSIGNED NOT NULL,
 business_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 unit_id BIGINT UNSIGNED NOT NULL,
 serial_number VARCHAR(120) NOT NULL,
 net_cost_clp BIGINT UNSIGNED NULL,
 PRIMARY KEY (dispatch_id,unit_id),
 FOREIGN KEY (business_id,dispatch_id,product_id) REFERENCES advance_dispatch_items(business_id,dispatch_id,product_id),
 FOREIGN KEY (unit_id) REFERENCES serial_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
