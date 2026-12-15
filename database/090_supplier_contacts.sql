-- RT-006: contactos comerciales adicionales por proveedor.
-- Aplicar después de 007 y las migraciones existentes. No modifica ni copia contactos históricos.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.supplier_contacts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 supplier_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 role_label VARCHAR(100) NOT NULL DEFAULT '',
 email VARCHAR(160) NOT NULL DEFAULT '',
 phone VARCHAR(40) NOT NULL DEFAULT '',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 request_id CHAR(36) NOT NULL,
 payload_hash CHAR(64) NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 updated_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_supplier_contact_request(business_id,request_id),
 KEY idx_supplier_contact_list(business_id,supplier_id,is_active,id),
 CONSTRAINT fk_supplier_contact_supplier FOREIGN KEY(business_id,supplier_id)
 REFERENCES maderas7_ttrazabilidad.suppliers(business_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
