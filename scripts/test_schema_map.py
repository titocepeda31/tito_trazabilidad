import tempfile
import unittest
from pathlib import Path
from schema_map import parse_migrations
from database_impact import build, write_index


class SchemaMapTests(unittest.TestCase):
    def test_columns_keys_and_redaction(self):
        sql = """-- CREATE TABLE false_table (id INT);
CREATE TABLE IF NOT EXISTS shop.payments (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 amount DECIMAL(12,2) NOT NULL,
 code VARCHAR(24) DEFAULT 'private;value,reason()',
 status ENUM('a','private-secret') NOT NULL,
 UNIQUE KEY uq_payment (id,code),
 INDEX idx_amount (amount),
 CONSTRAINT fk_payment FOREIGN KEY(id,code) REFERENCES shop.sales(id,code),
 CHECK (amount > 0)
);
"""
        rows = parse_migrations({"database/001_base.sql": sql})["payments"]
        self.assertIn(("CREATE", "COLUMN", "amount", "DECIMAL(12,2); NOT NULL"), [r[:4] for r in rows])
        self.assertIn(("CREATE", "PRIMARY", "primary", "(id)"), [r[:4] for r in rows])
        self.assertIn(("CREATE", "FOREIGN", "fk_payment", "(id, code) → sales(id, code)"), [r[:4] for r in rows])
        self.assertIn(("CREATE", "UNIQUE", "uq_payment", "(id, code)"), [r[:4] for r in rows])
        self.assertNotIn("private", str(rows))
        self.assertNotIn("false_table", parse_migrations({"a.sql": sql}))

    def test_alter_history_conditional_and_indexes(self):
        sql = """ALTER TABLE products ADD COLUMN qty INT NULL, MODIFY COLUMN price DECIMAL(9,2) NOT NULL;
ALTER TABLE products CHANGE COLUMN qty quantity BIGINT, DROP COLUMN old_qty;
SET @q=IF(1,'ALTER TABLE products ADD COLUMN category_id BIGINT UNSIGNED NULL','SELECT 1');
CREATE UNIQUE INDEX uq_category ON products(category_id, quantity);
"""
        rows = parse_migrations({"database/105_products.sql": sql})["products"]
        self.assertIn(("MODIFY", "COLUMN", "price", "DECIMAL(9,2); NOT NULL"), [r[:4] for r in rows])
        self.assertTrue(any(r[:3] == ("DROP", "COLUMN", "old_qty") for r in rows))
        cat = next(r for r in rows if r[2] == "category_id")
        self.assertEqual(cat[-2:], (3, "condicional/candidato"))
        self.assertTrue(any(r[:4] == ("CREATE", "UNIQUE", "uq_category", "(category_id, quantity)") for r in rows))

    def test_integration(self):
        sql = {"database/001_base.sql":"CREATE TABLE payments (id BIGINT PRIMARY KEY);"}
        data = build({}, sql)
        with tempfile.TemporaryDirectory() as tmp:
            out = Path(tmp)
            write_index(out, data, "source", schema_map=parse_migrations(sql))
            table = (out/"tablas/payments.md").read_text()
            self.assertIn("Schema Map", table)
            self.assertIn("| CREATE | COLUMN | id | BIGINT;", table)
            self.assertIn("migración", table.lower())
            self.assertEqual((out/"SOURCE_COMMIT.txt").read_text(), "source\n")

if __name__ == "__main__":
    unittest.main()
