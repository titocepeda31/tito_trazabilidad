-- RT-004. Alta rápida idempotente y auditoría. Aplicar antes del backend, con respaldo.
-- 088 de compras en tránsito aparcada; esta migración es independiente.
CREATE TABLE IF NOT EXISTS pos_client_requests (
 business_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 cash_session_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NOT NULL,
 payload_hash CHAR(64) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(business_id,request_id),
 KEY idx_pos_client_actor(business_id,actor_id,created_at),
 CONSTRAINT fk_pos_client_business FOREIGN KEY(business_id) REFERENCES businesses(id),
 CONSTRAINT fk_pos_client_actor FOREIGN KEY(actor_id) REFERENCES users(id),
 CONSTRAINT fk_pos_client_warehouse FOREIGN KEY(warehouse_id) REFERENCES warehouses(id),
 CONSTRAINT fk_pos_client_session FOREIGN KEY(cash_session_id) REFERENCES cash_sessions(id),
 CONSTRAINT fk_pos_client_client FOREIGN KEY(client_id) REFERENCES habitual_clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SHOW COLUMNS FROM pos_client_requests;
SHOW INDEX FROM pos_client_requests;
