-- 091: plan de cuotas CLP, reutiliza credit_accounts y credit_payments.
-- Ejecutar en pruebas tras respaldo; no modifica ni recalcula créditos existentes.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_installment_plans (
 account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 initial_payment_id BIGINT UNSIGNED NOT NULL,
 initial_payment_clp BIGINT UNSIGNED NOT NULL,
 installments_json TEXT NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_credit_plan_initial_payment(initial_payment_id),
 KEY idx_credit_plan_business(business_id,account_id),
 FOREIGN KEY(account_id) REFERENCES maderas7_ttrazabilidad.credit_accounts(id),
 FOREIGN KEY(initial_payment_id) REFERENCES maderas7_ttrazabilidad.credit_payments(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(created_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
