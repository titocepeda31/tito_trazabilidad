-- 078: incidencias internas de QA. No modifica datos operacionales.
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.qa_incidents (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 module_code VARCHAR(40) NOT NULL,
 title VARCHAR(160) NOT NULL,
 priority ENUM('low','medium','high','critical') NOT NULL,
 description TEXT NOT NULL,
 steps TEXT NOT NULL,
 expected_result TEXT NOT NULL,
 observed_result TEXT NOT NULL,
 evidence_reference VARCHAR(250) NULL,
 status ENUM('open','in_progress','resolved','verified') NOT NULL DEFAULT 'open',
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_qa_incident_request(business_id,request_id),
 KEY idx_qa_incident_filter(business_id,status,module_code,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(created_by) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS maderas7_ttrazabilidad.qa_incident_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 incident_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 from_status VARCHAR(20) NOT NULL,
 to_status VARCHAR(20) NOT NULL,
 note TEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_qa_event_request(business_id,request_id),
 KEY idx_qa_event_history(business_id,incident_id,id),
 FOREIGN KEY(business_id) REFERENCES maderas7_ttrazabilidad.businesses(id),
 FOREIGN KEY(incident_id) REFERENCES maderas7_ttrazabilidad.qa_incidents(id),
 FOREIGN KEY(actor_id) REFERENCES maderas7_ttrazabilidad.users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SELECT COUNT(*) AS tablas_instaladas FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('qa_incidents','qa_incident_events');
