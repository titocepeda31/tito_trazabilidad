-- Ejecutar después de 081 y 082 con respaldo. No asigna gavetas por suposición.
ALTER TABLE pos_terminals
 ADD COLUMN IF NOT EXISTS cash_drawer_id BIGINT UNSIGNED NULL,
 ADD UNIQUE INDEX IF NOT EXISTS uq_terminal_cash_drawer (cash_drawer_id);
SHOW COLUMNS FROM pos_terminals LIKE 'cash_drawer_id';
SHOW INDEX FROM pos_terminals WHERE Key_name='uq_terminal_cash_drawer';
