-- RT-003: compras en tránsito y enlace a las reservas existentes. Respaldo antes de aplicar.
-- Ejecutar antes del backend; no crea stock, ventas, cobros ni series.
CREATE TABLE IF NOT EXISTS incoming_purchases (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 supplier_id BIGINT UNSIGNED NOT NULL,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 purchase_reference VARCHAR(80) NOT NULL,
 expected_on DATE NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) NOT NULL,
 payload_hash CHAR(64) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_incoming_request (business_id,request_id),
 UNIQUE KEY uq_incoming_reference (business_id,supplier_id,purchase_reference),
 UNIQUE KEY uq_incoming_tenant (business_id,id),
 CONSTRAINT fk_incoming_business FOREIGN KEY (business_id) REFERENCES businesses(id),
 CONSTRAINT fk_incoming_supplier FOREIGN KEY (business_id,supplier_id) REFERENCES suppliers(business_id,id),
 CONSTRAINT fk_incoming_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
 CONSTRAINT fk_incoming_actor FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS incoming_purchase_items (
 purchase_id BIGINT UNSIGNED NOT NULL,
 business_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 ordered_quantity DECIMAL(14,3) UNSIGNED NOT NULL,
 received_quantity DECIMAL(14,3) UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (purchase_id,product_id),
 KEY idx_incoming_item_tenant (business_id,product_id,purchase_id),
 CONSTRAINT fk_incoming_item_purchase FOREIGN KEY (business_id,purchase_id) REFERENCES incoming_purchases(business_id,id),
 CONSTRAINT fk_incoming_item_product FOREIGN KEY (product_id) REFERENCES products(id),
 CONSTRAINT chk_incoming_item_qty CHECK (ordered_quantity>0 AND received_quantity<=ordered_quantity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE serial_reservation_items
 ADD COLUMN IF NOT EXISTS incoming_pending_quantity DECIMAL(14,3) UNSIGNED NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS incoming_reservation_links (
 business_id BIGINT UNSIGNED NOT NULL,
 purchase_id BIGINT UNSIGNED NOT NULL,
 reservation_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 original_quantity DECIMAL(14,3) UNSIGNED NOT NULL,
 PRIMARY KEY (reservation_id,product_id),
 KEY idx_incoming_res_purchase (business_id,purchase_id,product_id,reservation_id),
 CONSTRAINT fk_incoming_res_purchase FOREIGN KEY (business_id,purchase_id) REFERENCES incoming_purchases(business_id,id),
 CONSTRAINT fk_incoming_res_line FOREIGN KEY (reservation_id,product_id) REFERENCES serial_reservation_items(reservation_id,product_id),
 CONSTRAINT chk_incoming_res_qty CHECK (original_quantity>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS incoming_purchase_receipts (
 receipt_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 purchase_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_incoming_receipt (business_id,purchase_id,receipt_id),
 CONSTRAINT fk_incoming_receipt_purchase FOREIGN KEY (business_id,purchase_id) REFERENCES incoming_purchases(business_id,id),
 CONSTRAINT fk_incoming_receipt_goods FOREIGN KEY (receipt_id) REFERENCES goods_receipts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SHOW COLUMNS FROM serial_reservation_items LIKE 'incoming_pending_quantity';
SHOW TABLES LIKE 'incoming_%';
