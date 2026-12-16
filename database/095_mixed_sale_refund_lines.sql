-- 095: reembolsos de venta mixta, después de 093 y 094.
-- Ejecutar únicamente en pruebas con respaldo; DDL no es atómico.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.sale_refund_lines (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 return_id BIGINT UNSIGNED NOT NULL,
 payment_line_id BIGINT UNSIGNED NOT NULL,
 amount_clp BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(120) NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_mixed_refund_return_payment(business_id,return_id,payment_line_id),
 KEY idx_mixed_refund_payment(business_id,payment_line_id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(return_id) REFERENCES maderas7_ttrazabilidad.customer_returns(id),
 FOREIGN KEY(payment_line_id) REFERENCES maderas7_ttrazabilidad.sale_payment_lines(id),
 FOREIGN KEY(created_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE maderas7_ttrazabilidad.bank_reconciliation_matches
 MODIFY COLUMN source_kind ENUM('sale','credit_payment','advance_receipt','advance_refund','credit_refund','customer_refund','sale_payment_line','sale_refund_line') NOT NULL;
-- No volver a ejecutar 094 tras 095: 094 no contiene el nuevo tipo de reembolso.
