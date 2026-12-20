import tempfile
import unittest
from pathlib import Path
from database_impact import build
from qa_impact import build_qa, load_catalog, route_matches, route_slug, write_qa
from schema_map import parse_migrations

def case(cid, *, routes=(), tables=(), files=(), module_files=(), priority="P0"):
    return dict(id=cid, group="test", expected="resultado", routes=list(routes),
                tables=list(tables), files=list(files), module_files=list(module_files),
                priority=priority)

class QAImpactTests(unittest.TestCase):
    def setUp(self):
        self.php = {"backend/public/index.php": """<?php
$app->post('/sales', function ($r) {
    $db->prepare("INSERT INTO sales VALUES (?)");
    updateStock();
});
$app->get('/other', function ($r) {
    $db->prepare("SELECT * FROM unrelated");
});
""", "backend/private/stock.php": """<?php
function updateStock() {
    $db->prepare("UPDATE stock SET qty=1");
}
"""}
        self.sql = {"database/001_base.sql": "CREATE TABLE sales (id INT); CREATE TABLE stock (qty INT); CREATE TABLE unrelated (id INT);"}
        self.data = build(self.php, self.sql)
        self.schema = parse_migrations(self.sql)
        self.catalog = {"source": {"ref": "test", "path": "matrix", "blob_sha": "abc"},
                        "cases": [case("POS-01", routes=["POST /sales"], tables=["sales"]),
                                  case("INV-01", tables=["stock"]),
                                  case("UI-01", files=["src/Sales.jsx"], priority="UI"),
                                  case("UI-02", module_files=["src/Sales.jsx"], priority="P1"),
                                  case("OTHER-01", routes=["GET /other"]),
                                  case("MISSING-01", tables=["missing"])]}

    def test_reference_matches(self):
        self.assertTrue(route_matches("GET /sales/{id}", "GET", "/sales/{sale_id}"))
        self.assertFalse(route_matches("GET /sales", "POST", "/sales"))
        self.assertFalse(route_matches("/sales", "POST", "/sales/other"))

    def test_candidates_and_no_unrelated_leak(self):
        _, tables, files, routes = build_qa(self.catalog, self.data, self.schema)
        selected = next(v["cases"] for v in routes.values() if v["route"] == "/sales")
        self.assertEqual(set(selected), {"POS-01", "INV-01"})
        self.assertIn("ruta matriz QA", selected["POS-01"])
        self.assertIn("tabla candidata: stock", selected["INV-01"])
        self.assertEqual(set(tables["stock"]), {"POS-01", "INV-01"})
        self.assertEqual(set(files["backend/private/stock.php"]), {"POS-01", "INV-01"})
        self.assertEqual(set(files["src/Sales.jsx"]), {"UI-01", "UI-02"})
        self.assertEqual(set(files["database/001_base.sql"]), {"POS-01", "INV-01"})
        self.assertNotIn("OTHER-01", tables["sales"])
        self.assertNotIn("MISSING-01", tables["sales"])

    def test_output_and_missing_coverage(self):
        paths = set(self.php) | set(self.sql) | {"src/Unmapped.jsx"}
        with tempfile.TemporaryDirectory() as d:
            out = Path(d)
            stats = write_qa(out, self.catalog, self.data, self.schema, paths)
            self.assertIn("Sin casos asociados", (out/"qa/archivos/src/Unmapped.jsx.md").read_text())
            overview = (out/"qa/README.md").read_text()
            self.assertIn("MISSING-01", overview)
            self.assertIn("src/Sales.jsx", overview)
            self.assertEqual(stats["unlinked_cases"], 3)
            self.assertIn("no pruebas ejecutadas", overview)
            p = next(r for r in self.data[-1] if r[2] == "/sales")
            self.assertTrue((out/"qa/procesos"/(route_slug(*p[:4])+".md")).is_file())

    def test_real_catalog(self):
        c = load_catalog()
        ids = {x["id"] for x in c["cases"]}
        self.assertTrue({"POS-01", "RT014-04", "QA-UI-055"} <= ids)
        self.assertGreaterEqual(len(ids), 119)
        self.assertTrue(all(x["expected"] for x in c["cases"]))

    def test_duplicate_catalog_fails(self):
        import json
        with tempfile.TemporaryDirectory() as d:
            path = Path(d)/"cases.json"
            path.write_text(json.dumps({"cases": [case("X-01", tables=["sales"])]*2}))
            with self.assertRaises(ValueError):
                load_catalog(path)

if __name__ == "__main__":
    unittest.main()
