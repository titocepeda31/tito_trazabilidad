-- 045: estructura de cuentas reajustables UF, todavía sin activación de cobros.
-- Respaldo y backend actualizado; aplicar después de 044. No modifica créditos existentes.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_uf_accounts (
 account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_snapshot_id BIGINT UNSIGNED NOT NULL,
 principal_uf DECIMAL(23,6) NOT NULL,
 origin_date DATE NOT NULL,
 origin_uf_rate_id BIGINT UNSIGNED NOT NULL,
 origin_reference_clp BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_credit_uf_sale_snapshot(sale_snapshot_id),
 KEY idx_credit_uf_business(business_id,origin_date),
 FOREIGN KEY(account_id) REFERENCES maderas7_ttrazabilidad.credit_accounts(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(sale_snapshot_id) REFERENCES maderas7_ttrazabilidad.sale_commercial_snapshots(id),
 FOREIGN KEY(origin_uf_rate_id) REFERENCES maderas7_ttrazabilidad.business_uf_rates(id),
 FOREIGN KEY(created_by) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK(principal_uf>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_uf_payment_snapshots (
 payment_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 account_id BIGINT UNSIGNED NOT NULL,
 business_id BIGINT UNSIGNED NOT NULL,
 paid_on DATE NOT NULL,
 uf_rate_id BIGINT UNSIGNED NOT NULL,
 clp_per_uf DECIMAL(12,2) NOT NULL,
 amount_clp BIGINT UNSIGNED NOT NULL,
 before_uf DECIMAL(23,6) NOT NULL,
 paid_uf DECIMAL(23,6) NOT NULL,
 remaining_uf DECIMAL(23,6) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_credit_uf_payment_account(business_id,account_id,paid_on,payment_id),
 FOREIGN KEY(payment_id) REFERENCES maderas7_ttrazabilidad.credit_payments(id),
 FOREIGN KEY(account_id) REFERENCES maderas7_ttrazabilidad.credit_uf_accounts(account_id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(uf_rate_id) REFERENCES maderas7_ttrazabilidad.business_uf_rates(id),
 CHECK(amount_clp>0 AND paid_uf>0 AND before_uf>=paid_uf AND remaining_uf=before_uf-paid_uf)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('credit_uf_accounts','credit_uf_payment_snapshots');
