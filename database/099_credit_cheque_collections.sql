-- 099: un cobro de cheque se vincula a un único abono real.
-- Instalar después de 098 en pruebas con respaldo.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_cheque_collections (
 cheque_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 payment_id BIGINT UNSIGNED NOT NULL,
 collected_by BIGINT UNSIGNED NOT NULL,
 collected_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_cheque_collection_payment (payment_id),
 KEY idx_cheque_collection_account (business_id,account_id),
 FOREIGN KEY (cheque_id) REFERENCES maderas7_ttrazabilidad.credit_cheques(id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (account_id) REFERENCES maderas7_ttrazabilidad.credit_accounts(id),
 FOREIGN KEY (payment_id) REFERENCES maderas7_ttrazabilidad.credit_payments(id),
 FOREIGN KEY (collected_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
