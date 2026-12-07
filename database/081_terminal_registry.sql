-- 081: MariaDB. Respaldar antes de ejecutar. No borrar terminales históricos.
ALTER TABLE pos_terminals
 ADD COLUMN IF NOT EXISTS registered_only TINYINT(1) NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL,
 ADD COLUMN IF NOT EXISTS archived_by BIGINT UNSIGNED NULL;
ALTER TABLE pos_terminal_pairings
 ADD COLUMN IF NOT EXISTS target_terminal_id BIGINT UNSIGNED NULL,
 ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL,
 ADD INDEX IF NOT EXISTS idx_pair_target (business_id,target_terminal_id,redeemed_at,cancelled_at);
SELECT COUNT(*)=5 AS terminal_registry_ready
FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND
 ((TABLE_NAME='pos_terminals' AND COLUMN_NAME IN ('registered_only','archived_at','archived_by'))
 OR (TABLE_NAME='pos_terminal_pairings' AND COLUMN_NAME IN ('target_terminal_id','cancelled_at')));
