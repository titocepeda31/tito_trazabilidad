-- 100: registro preliminar de transferencias; no genera abonos ni ingresos.
-- Instalar solo en pruebas con respaldo, después de 099.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_bank_transfers (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NOT NULL,
 bank_reference VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 amount_clp BIGINT UNSIGNED NOT NULL,
 transferred_on DATE NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_credit_transfer_ref (business_id,bank_reference),
 UNIQUE KEY uq_credit_transfer_request (business_id,request_id),
 KEY idx_credit_transfer_client (business_id,client_id,id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (client_id) REFERENCES maderas7_ttrazabilidad.habitual_clients(id),
 FOREIGN KEY (created_by) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK (amount_clp > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
