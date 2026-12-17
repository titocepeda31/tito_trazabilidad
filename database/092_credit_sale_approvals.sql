-- 092: autorizaciones de venta a crédito, independientes de descuentos.
-- Aplicar después de 091 en pruebas. No modifica ventas ni cuentas existentes.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_sale_approvals (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 cashier_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NOT NULL,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 cash_session_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) NOT NULL,
 payload_hash CHAR(64) NOT NULL,
 snapshot_json TEXT NOT NULL,
 status VARCHAR(16) NOT NULL DEFAULT 'pending',
 requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expires_at DATETIME NOT NULL,
 decided_by BIGINT UNSIGNED NULL,
 decided_at DATETIME NULL,
 decision_reason VARCHAR(250) NULL,
 used_sale_id BIGINT UNSIGNED NULL,
 used_at DATETIME NULL,
 UNIQUE KEY uq_credit_approval_request(business_id,request_id),
 UNIQUE KEY uq_credit_approval_sale(used_sale_id),
 KEY idx_credit_approval_queue(business_id,status,expires_at,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(cashier_id) REFERENCES maderas7_ttrazabilidad.users(id),
 FOREIGN KEY(client_id) REFERENCES maderas7_ttrazabilidad.habitual_clients(id),
 FOREIGN KEY(decided_by) REFERENCES maderas7_ttrazabilidad.users(id),
 FOREIGN KEY(used_sale_id) REFERENCES maderas7_ttrazabilidad.sales(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
