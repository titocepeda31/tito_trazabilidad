-- #183: apertura interna de cajas. Opt-in; no convierte existencias al instalar.
-- Ejecutar en la BD seleccionada, después de SQL111 y del esquema de bodegas/series.
CREATE TABLE IF NOT EXISTS product_pack_links (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 box_product_id BIGINT UNSIGNED NOT NULL,
 unit_product_id BIGINT UNSIGNED NOT NULL,
 units_per_box INT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY pack_source (business_id,box_product_id),
 UNIQUE KEY pack_owner (business_id,id),
 KEY pack_target (business_id,unit_product_id),
 CONSTRAINT pack_link_business FOREIGN KEY (business_id) REFERENCES businesses(id),
 CONSTRAINT pack_link_box FOREIGN KEY (box_product_id) REFERENCES products(id),
 CONSTRAINT pack_link_unit FOREIGN KEY (unit_product_id) REFERENCES products(id),
 CONSTRAINT pack_link_actor FOREIGN KEY (created_by) REFERENCES users(id),
 CHECK (box_product_id <> unit_product_id),
 CHECK (units_per_box BETWEEN 2 AND 1000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS pack_openings (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii NOT NULL,
 link_id BIGINT UNSIGNED NOT NULL,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 receipt_line_id BIGINT UNSIGNED NOT NULL,
 boxes INT UNSIGNED NOT NULL,
 units INT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL CHECK (JSON_VALID(snapshot_json)),
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY opening_request (business_id,request_id),
 KEY opening_cost_source (business_id,receipt_line_id),
 CONSTRAINT opening_link FOREIGN KEY (business_id,link_id) REFERENCES product_pack_links(business_id,id),
 CONSTRAINT opening_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
 CONSTRAINT opening_receipt_line FOREIGN KEY (receipt_line_id) REFERENCES goods_receipt_items(id),
 CONSTRAINT opening_actor FOREIGN KEY (created_by) REFERENCES users(id),
 CHECK (boxes > 0 AND units >= boxes)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
