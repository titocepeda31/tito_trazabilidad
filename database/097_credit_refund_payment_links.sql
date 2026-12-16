-- 097: vínculo de reembolso de crédito al abono original (después de 096).
-- Ejecutar solo en pruebas con respaldo. No habilita nuevos cobros.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_refund_payment_links (
 refund_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 payment_id BIGINT UNSIGNED NOT NULL,
 instrument VARCHAR(24) NOT NULL,
 KEY idx_credit_refund_payment (business_id,account_id,payment_id),
 FOREIGN KEY (refund_id) REFERENCES maderas7_ttrazabilidad.credit_refunds(id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (account_id) REFERENCES maderas7_ttrazabilidad.credit_accounts(id),
 FOREIGN KEY (payment_id) REFERENCES maderas7_ttrazabilidad.credit_payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
