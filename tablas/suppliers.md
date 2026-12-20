# suppliers

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| suppliers | C | backend/private/receipt_xml.php | 166 |
| suppliers | R | backend/private/origin_catalog.php | 85 |
| suppliers | R | backend/private/pilot_setup.php | 30 |
| suppliers | R | backend/private/receipt_xml.php | 66 |
| suppliers | R | backend/private/receipt_xml.php | 164 |
| suppliers | R | backend/private/receipts.php | 36 |
| suppliers | R | backend/private/receipts.php | 45 |
| suppliers | R | backend/private/service_cases.php | 112 |
| suppliers | R | backend/private/supplier_contacts.php | 28 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /receipts/supplier-costs](../procesos/receipts-get-receipts-supplier-costs-39.md)
- [GET /receipts/suppliers](../procesos/receipts-get-receipts-suppliers-34.md)
- [GET /service/held-units](../procesos/service_cases-get-service-held-units-115.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)
- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)

## Relaciones históricas de migraciones

- product_suppliers → suppliers (database/007_origin_catalog.sql:64)
- receipt_supplier_codes → suppliers (database/079_receipt_xml.sql:27)
- receipt_supplier_snapshots → suppliers (database/008_receipt_suppliers.sql:12)
- serial_units → suppliers (database/009_serial_units.sql:29)
- serial_units → suppliers (database/034_serial_opening_batches.sql:38)
- supplier_contacts → suppliers (database/090_supplier_contacts.sql:22)
- suppliers → businesses (database/007_origin_catalog.sql:42)

## Triggers declarados

