-- 079: origen XML de recepciones y equivalencias por proveedor.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.receipt_xml_sources (
 receipt_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 issuer_rut VARCHAR(16) NOT NULL,
 recipient_rut VARCHAR(16) NOT NULL,
 document_type SMALLINT UNSIGNED NOT NULL,
 folio VARCHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 issue_on DATE NOT NULL,
 xml_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 xml_bytes MEDIUMBLOB NOT NULL,
 mapping_json MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_receipt_xml_document(business_id,issuer_rut,document_type,folio),
 FOREIGN KEY(receipt_id) REFERENCES maderas7_ttrazabilidad.goods_receipts(id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.receipt_supplier_codes (
 business_id BIGINT UNSIGNED NOT NULL,
 supplier_id BIGINT UNSIGNED NOT NULL,
 code_type VARCHAR(20) COLLATE utf8mb4_bin NOT NULL,
 code_value VARCHAR(80) COLLATE utf8mb4_bin NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(business_id,supplier_id,code_type,code_value),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(supplier_id) REFERENCES maderas7_ttrazabilidad.suppliers(id),
 FOREIGN KEY(product_id) REFERENCES maderas7_ttrazabilidad.products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('receipt_xml_sources','receipt_supplier_codes');
