-- RT-001.3: ejecutar después de 084 y respaldo, en maderas7_ttrazabilidad.
-- No reconstruye cambios anteriores ni modifica rendiciones.
CREATE TABLE IF NOT EXISTS cash_drawer_fund_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 business_id BIGINT UNSIGNED NOT NULL,
 drawer_id BIGINT UNSIGNED NOT NULL,
 previous_clp BIGINT UNSIGNED NULL,
 new_clp BIGINT UNSIGNED NOT NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 actor_email VARCHAR(254) NOT NULL,
 reason VARCHAR(250) NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_fund_history_drawer (business_id,drawer_id,id),
 CONSTRAINT fk_fund_history_business FOREIGN KEY (business_id) REFERENCES businesses(id),
 CONSTRAINT fk_fund_history_drawer FOREIGN KEY (drawer_id) REFERENCES cash_drawers(id),
 CONSTRAINT fk_fund_history_actor FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SHOW COLUMNS FROM cash_drawer_fund_history;
SHOW INDEX FROM cash_drawer_fund_history;
