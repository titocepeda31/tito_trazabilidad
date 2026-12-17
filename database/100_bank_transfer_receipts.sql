-- 100: transferencias bancarias verificadas y asignaciones a abonos.
-- Fase preparatoria; requiere cartola bancaria SQL 047 y migraciones hasta 099.
-- Instalar solamente tras revisión y respaldo en pruebas.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.bank_transfer_receipts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NOT NULL,
 bank_entry_id BIGINT UNSIGNED NOT NULL,
 bank_account_key VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 bank_reference VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 amount_clp BIGINT UNSIGNED NOT NULL,
 received_on DATE NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 cancelled_by BIGINT UNSIGNED NULL,
 cancelled_at TIMESTAMP NULL DEFAULT NULL,
 cancellation_reason VARCHAR(250) NULL,
 cancellation_request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 cancellation_payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 UNIQUE KEY uq_transfer_cancel_request (business_id,cancellation_request_id),
 UNIQUE KEY uq_transfer_bank_entry (bank_entry_id),
 -- Conservative company-wide reference uniqueness until physical bank accounts are canonical.
 UNIQUE KEY uq_transfer_bank_reference (business_id,bank_reference),
 UNIQUE KEY uq_transfer_receipt_request (business_id,request_id),
 KEY idx_transfer_client (business_id,client_id,id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (cancelled_by) REFERENCES maderas7_ttrazabilidad.users(id),
 FOREIGN KEY (bank_entry_id) REFERENCES maderas7_ttrazabilidad.bank_statement_entries(id),
 FOREIGN KEY (client_id) REFERENCES maderas7_ttrazabilidad.habitual_clients(id),
 FOREIGN KEY (created_by) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK (amount_clp > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.bank_transfer_batches (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 transfer_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 applied_clp BIGINT UNSIGNED NOT NULL,
 remaining_clp BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_transfer_batch_request (business_id,request_id),
 KEY idx_transfer_batch_receipt (business_id,transfer_id,id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (transfer_id) REFERENCES maderas7_ttrazabilidad.bank_transfer_receipts(id),
 FOREIGN KEY (created_by) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK (applied_clp > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.bank_transfer_allocations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 transfer_id BIGINT UNSIGNED NOT NULL,
 batch_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 payment_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reversed_by BIGINT UNSIGNED NULL,
 reversed_at TIMESTAMP NULL DEFAULT NULL,
 reverse_reason VARCHAR(250) NULL,
 reverse_request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 reverse_payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 UNIQUE KEY uq_transfer_allocation_reverse (business_id,reverse_request_id),
 FOREIGN KEY (reversed_by) REFERENCES maderas7_ttrazabilidad.users(id),
 UNIQUE KEY uq_transfer_payment (payment_id),
 KEY idx_transfer_allocations (business_id,transfer_id,id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (transfer_id) REFERENCES maderas7_ttrazabilidad.bank_transfer_receipts(id),
 FOREIGN KEY (batch_id) REFERENCES maderas7_ttrazabilidad.bank_transfer_batches(id),
 FOREIGN KEY (account_id) REFERENCES maderas7_ttrazabilidad.credit_accounts(id),
 FOREIGN KEY (payment_id) REFERENCES maderas7_ttrazabilidad.credit_payments(id),
 FOREIGN KEY (created_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reference of an ordinary immediate transfer sale. No new collection is created.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.bank_transfer_sale_references (
 sale_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 bank_reference VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_direct_transfer_ref (business_id,bank_reference),
 FOREIGN KEY (sale_id) REFERENCES maderas7_ttrazabilidad.sales(id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (created_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Append source only after confirming existing enum matches SQL 095. DDL commits separately.
ALTER TABLE maderas7_ttrazabilidad.bank_reconciliation_matches
 MODIFY COLUMN source_kind ENUM('sale','credit_payment','advance_receipt','advance_refund','credit_refund','customer_refund','sale_payment_line','sale_refund_line','bank_transfer_receipt') NOT NULL;
