-- RT-001: aplicar después de 085 y respaldo. No modifica fondos ni movimientos.
CREATE TABLE IF NOT EXISTS cash_fund_discrepancies (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 business_id BIGINT UNSIGNED NOT NULL,
 drawer_id BIGINT UNSIGNED NOT NULL,
 reported_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 authorized_clp BIGINT UNSIGNED NOT NULL,
 received_clp BIGINT UNSIGNED NOT NULL,
 fund_set_at DATETIME NOT NULL,
 reason VARCHAR(250) NOT NULL,
 status ENUM('pending','resolved') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 resolved_by BIGINT UNSIGNED NULL,
 resolved_at DATETIME NULL,
 resolution_note VARCHAR(250) NULL,
 resolved_fund_clp BIGINT UNSIGNED NULL,
 resolved_fund_set_at DATETIME NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uq_cash_discrepancy_request (business_id,request_id),
 KEY idx_cash_discrepancy_drawer (business_id,drawer_id,status),
 KEY idx_cash_discrepancy_status (business_id,status,id),
 CONSTRAINT fk_cash_discrepancy_business FOREIGN KEY (business_id) REFERENCES businesses(id),
 CONSTRAINT fk_cash_discrepancy_drawer FOREIGN KEY (drawer_id) REFERENCES cash_drawers(id),
 CONSTRAINT fk_cash_discrepancy_reporter FOREIGN KEY (reported_by) REFERENCES users(id),
 CONSTRAINT fk_cash_discrepancy_resolver FOREIGN KEY (resolved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SHOW COLUMNS FROM cash_fund_discrepancies;
SHOW INDEX FROM cash_fund_discrepancies;
