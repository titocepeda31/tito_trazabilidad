-- 096: componentes del pie inicial de venta a crédito. Después de 091 y 092.
-- Solo pruebas con respaldo. No habilita cobro real.
-- Cada componente referencia un abono REAL en credit_payments, no un segundo ingreso.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_initial_payment_lines (
 payment_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 line_number SMALLINT UNSIGNED NOT NULL,
 instrument VARCHAR(24) NOT NULL,
 UNIQUE KEY uq_credit_initial_line(business_id,account_id,line_number),
 FOREIGN KEY(payment_id) REFERENCES maderas7_ttrazabilidad.credit_payments(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(account_id) REFERENCES maderas7_ttrazabilidad.credit_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
