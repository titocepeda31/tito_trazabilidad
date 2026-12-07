-- 082: ejecutar después de 081, previo respaldo. Conserva fixed y shift.
ALTER TABLE pos_terminals
 MODIFY COLUMN kind ENUM('fixed','shift','permanent') NOT NULL;
ALTER TABLE pos_terminal_pairings
 MODIFY COLUMN kind ENUM('fixed','shift','permanent') NOT NULL;
SHOW COLUMNS FROM pos_terminals LIKE 'kind';
SHOW COLUMNS FROM pos_terminal_pairings LIKE 'kind';
