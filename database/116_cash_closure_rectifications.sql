-- SQL116: auditoría de rectificaciones administrativas; no modifica cierres ni movimientos.
CREATE TABLE IF NOT EXISTS cash_closure_rectifications (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 cash_session_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 previous_rectification_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 previous_counted_clp BIGINT UNSIGNED NOT NULL,
 new_counted_clp BIGINT UNSIGNED NOT NULL,
 expected_clp BIGINT NOT NULL,
 reason VARCHAR(250) NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 actor_email VARCHAR(190) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_cash_rectification_request (business_id,request_id),
 KEY idx_cash_rectification_session (business_id,cash_session_id,id),
 CONSTRAINT fk_cash_rectification_business FOREIGN KEY (business_id) REFERENCES businesses(id),
 CONSTRAINT fk_cash_rectification_session FOREIGN KEY (cash_session_id) REFERENCES cash_sessions(id),
 CONSTRAINT fk_cash_rectification_actor FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
