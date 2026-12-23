-- Preparada para revisión. NO ejecutar en negocio sin autorización.
-- CI: únicamente base desechable tito_qa. Sin modificación de documentos emitidos.
CREATE TABLE IF NOT EXISTS return_staff_permissions (
 business_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 can_return_without_approval TINYINT(1) NOT NULL DEFAULT 0,
 can_approve_returns TINYINT(1) NOT NULL DEFAULT 0,
 can_approve_cancellations TINYINT(1) NOT NULL DEFAULT 0,
 can_cancel_without_approval TINYINT(1) NOT NULL DEFAULT 0,
 updated_by BIGINT UNSIGNED NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(business_id,user_id),
 FOREIGN KEY(business_id) REFERENCES businesses(id),
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS return_permission_changes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 target_user_id BIGINT UNSIGNED NOT NULL,
 changed_by BIGINT UNSIGNED NOT NULL,
 before_json TEXT NOT NULL,
 after_json TEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(business_id) REFERENCES businesses(id),
 FOREIGN KEY(target_user_id) REFERENCES users(id),
 FOREIGN KEY(changed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS return_operation_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 business_id BIGINT UNSIGNED NOT NULL,
 sale_id BIGINT UNSIGNED NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 operation_kind ENUM('return','void') NOT NULL,
 payload_json TEXT NOT NULL,
 payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 status ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
 decided_by BIGINT UNSIGNED NULL,
 decision_reason VARCHAR(250) NULL,
 decided_at DATETIME NULL,
 executed_by BIGINT UNSIGNED NULL,
 result_return_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 completed_at DATETIME NULL,
 UNIQUE KEY uq_return_request(business_id,request_id),
 KEY ix_return_queue(business_id,status,id),
 KEY ix_return_source(business_id,sale_id,id),
 FOREIGN KEY(business_id) REFERENCES businesses(id),
 FOREIGN KEY(sale_id) REFERENCES sales(id),
 FOREIGN KEY(requested_by) REFERENCES users(id),
 FOREIGN KEY(decided_by) REFERENCES users(id),
 FOREIGN KEY(executed_by) REFERENCES users(id),
 FOREIGN KEY(result_return_id) REFERENCES customer_returns(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sustituye únicamente el guard de P10: conserva el bloqueo salvo recepción
-- completa acumulada Y autorización de anulación consumida en la transacción.
-- Guardas de crédito/UF y demás triggers permanecen intactos.
DROP TRIGGER IF EXISTS tito_prevent_void_after_return;
DELIMITER $$
CREATE TRIGGER tito_prevent_void_after_return BEFORE UPDATE ON sales FOR EACH ROW
BEGIN
 IF NEW.status='voided' AND OLD.status<>'voided'
    AND EXISTS(SELECT 1 FROM customer_returns r WHERE r.business_id=OLD.business_id AND r.sale_id=OLD.id)
    AND (
      NOT EXISTS(SELECT 1 FROM return_operation_requests a JOIN customer_returns r ON r.id=a.result_return_id AND r.business_id=a.business_id AND r.sale_id=a.sale_id
        WHERE a.business_id=OLD.business_id AND a.sale_id=OLD.id AND a.operation_kind='void' AND a.status='completed' AND a.executed_by=NEW.voided_by)
      OR EXISTS(SELECT 1 FROM sale_items i WHERE i.sale_id=OLD.id AND (
        i.quantity<>(SELECT COALESCE(SUM(ri.quantity),0) FROM customer_return_items ri JOIN customer_returns r ON r.id=ri.return_id AND r.business_id=OLD.business_id WHERE ri.sale_item_id=i.id AND r.sale_id=OLD.id)
        OR i.subtotal_clp<>(SELECT COALESCE(SUM(ri.amount_clp),0) FROM customer_return_items ri JOIN customer_returns r ON r.id=ri.return_id AND r.business_id=OLD.business_id WHERE ri.sale_item_id=i.id AND r.sale_id=OLD.id)))
    )
 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Anulacion requiere saldo completamente devuelto y autorizacion registrada';
 END IF;
END$$
DELIMITER ;
