-- 098: registro y seguimiento de cheques que respaldan cuentas a crédito CLP.
-- Instalar en pruebas con respaldo. No registra abonos ni fondos.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_cheques (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NOT NULL,
 bank_name VARCHAR(80) NOT NULL,
 cheque_number VARCHAR(60) NOT NULL,
 amount_clp BIGINT UNSIGNED NOT NULL,
 cheque_on DATE NOT NULL,
 received_on DATE NOT NULL,
 expected_collection_on DATE NOT NULL,
 status ENUM('received','deposited','collected','rejected','cancelled') NOT NULL DEFAULT 'received',
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_cheque_identity (business_id,client_id,bank_name,cheque_number),
 KEY idx_cheque_due (business_id,status,expected_collection_on),
 KEY idx_cheque_account (business_id,account_id,status),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (account_id) REFERENCES maderas7_ttrazabilidad.credit_accounts(id),
 FOREIGN KEY (client_id) REFERENCES maderas7_ttrazabilidad.habitual_clients(id),
 FOREIGN KEY (created_by) REFERENCES maderas7_ttrazabilidad.users(id),
 CHECK (amount_clp > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.credit_cheque_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 cheque_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 previous_status VARCHAR(16) NULL,
 new_status VARCHAR(16) NOT NULL,
 reference VARCHAR(120) NULL,
 reason VARCHAR(250) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_cheque_event_request (business_id,request_id),
 KEY idx_cheque_event_history (business_id,cheque_id,id),
 FOREIGN KEY (business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY (cheque_id) REFERENCES maderas7_ttrazabilidad.credit_cheques(id),
 FOREIGN KEY (actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
