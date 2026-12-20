# receipt_supplier_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| receipt_supplier_snapshots | C | backend/private/receipts.php | 180 |
| receipt_supplier_snapshots | R | backend/private/receipt_xml.php | 74 |
| receipt_supplier_snapshots | R | backend/private/receipt_xml.php | 135 |
| receipt_supplier_snapshots | R | backend/private/receipts.php | 47 |
| receipt_supplier_snapshots | R | backend/private/receipts.php | 55 |
| receipt_supplier_snapshots | R | backend/private/receipts.php | 63 |
| receipt_supplier_snapshots | R | backend/private/serials.php | 156 |
| receipt_supplier_snapshots | R | backend/private/traceability.php | 9 |

## Rutas candidatas

- [GET /receipts](../procesos/receipts-get-receipts-52.md)
- [GET /receipts/supplier-costs](../procesos/receipts-get-receipts-supplier-costs-39.md)
- [GET /serials/units](../procesos/serials-get-serials-units-152.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)
- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)

## Relaciones históricas de migraciones

- receipt_supplier_snapshots → goods_receipts (database/008_receipt_suppliers.sql:13)
- receipt_supplier_snapshots → suppliers (database/008_receipt_suppliers.sql:12)

## Triggers declarados

