import tempfile
import unittest
from pathlib import Path
from database_impact import build, write_index

class ImpactTests(unittest.TestCase):
    def test_route_and_reverse_index(self):
        sql = {"database/001_base.sql": """
CREATE TABLE products (id INT);
CREATE TABLE sales (id INT, product_id INT REFERENCES products(id));
CREATE TABLE sale_items (id INT);
CREATE TABLE stock (id INT);
CREATE TRIGGER trg AFTER INSERT ON sales FOR EACH ROW SET @x=1;
"""}
        php = {"backend/public/index.php": """<?php
$app->post('/sales', function ($r) {
    $db->prepare("INSERT INTO sales VALUES (?)");
    $db->prepare("INSERT INTO sale_items VALUES (?) ON DUPLICATE KEY UPDATE id=id");
    reserveStock();
    // $db->prepare("DELETE FROM products");
    return $r;
});
$app->get('/products', function ($r) {
    $db->prepare("SELECT * FROM products");
});
""", "backend/private/stock.php": """<?php
function reserveStock() {
    $db->prepare("UPDATE stock SET id=1");
    checkProduct();
}
function checkProduct() {
    $db->prepare("SELECT * FROM products");
    reserveStock();
}
"""}
        data = build(php, sql)
        tables, relations, triggers, entries, routes = data
        sale = next(r for r in routes if r[2] == '/sales')
        self.assertEqual({(r[0],r[1]) for r in sale[4]}, {('sales','C'),('sale_items','C/U')})
        self.assertEqual({(r[0],r[1]) for r in sale[5]}, {('products','R'),('stock','U')})
        self.assertEqual(relations[0][:2], ('sales','products'))
        self.assertEqual(triggers[0][:4], ('sales','trg','AFTER','INSERT'))
        self.assertNotIn(('products','D'), {(r[0],r[1]) for r in entries})
        with tempfile.TemporaryDirectory() as tmp:
            out = Path(tmp)
            write_index(out, data, 'abc123')
            self.assertIn('POST /sales', (out/'tablas/stock.md').read_text())
            self.assertIn('GET /products', (out/'tablas/products.md').read_text())
            self.assertTrue((out/'procesos/venta.md').exists())
            self.assertEqual((out/'SOURCE_COMMIT.txt').read_text().strip(), 'abc123')

    def test_missing_schema_fails(self):
        with self.assertRaises(ValueError):
            build({}, {})

    def test_unrelated_route_does_not_leak(self):
        data = build({'backend/public/index.php': """<?php
$app->post('/sales', function ($r) {$db->prepare("INSERT INTO sales VALUES (1)");});
$app->delete('/other', function ($r) {$db->prepare("DELETE FROM sales");});
"""}, {'database/001.sql':'CREATE TABLE sales (id int);'})
        sale = next(r for r in data[-1] if r[2]=='/sales')
        self.assertEqual({r[1] for r in sale[4]+sale[5]}, {'C'})

if __name__ == '__main__':
    unittest.main()
