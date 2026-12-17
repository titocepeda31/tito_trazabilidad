-- RT-011 fase 1: componentes de pago de venta directa.
-- Preparación de esquema. NO aplicar antes de integrar caja, conciliación y reversas.
-- Para venta financiada, el crédito sigue en credit_accounts y los abonos en credit_payments;
-- no registrar un abono en las dos fuentes de dinero.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.sale_payment_lines (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 line_number SMALLINT UNSIGNED NOT NULL,
 method VARCHAR(24) NOT NULL,
 amount_clp BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(120) NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sale_payment_line(business_id,sale_id,line_number),
 KEY idx_sale_payment_method(business_id,method,created_at),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(sale_id) REFERENCES maderas7_ttrazabilidad.sales(id),
 FOREIGN KEY(created_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
