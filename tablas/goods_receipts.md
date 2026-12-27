# goods_receipts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| goods_receipts | C | backend/private/receipts.php | 186 |
| goods_receipts | R | backend/private/inventory_reports.php | 66 |
| goods_receipts | R | backend/private/origin_catalog.php | 51 |
| goods_receipts | R | backend/private/receipt_costs.php | 66 |
| goods_receipts | R | backend/private/receipt_xml.php | 74 |
| goods_receipts | R | backend/private/receipt_xml.php | 135 |
| goods_receipts | R | backend/private/receipts.php | 48 |
| goods_receipts | R | backend/private/receipts.php | 56 |
| goods_receipts | R | backend/private/receipts.php | 65 |
| goods_receipts | R | backend/private/receipts.php | 170 |
| goods_receipts | R | backend/private/receipts.php | 278 |
| goods_receipts | U | backend/private/receipts.php | 265 |

## Rutas candidatas

- [GET /origin-catalog](../procesos/origin_catalog-get-origin-catalog-46.md)
- [GET /products](../procesos/index-get-products-231.md)
- [GET /receipts](../procesos/receipts-get-receipts-53.md)
- [GET /receipts/supplier-costs](../procesos/receipts-get-receipts-supplier-costs-40.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)
- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)

## Relaciones históricas de migraciones

- receipt_cost_snapshots → goods_receipts (database/111_receipt_cost_snapshots.sql:14)
- receipt_supplier_snapshots → goods_receipts (database/008_receipt_suppliers.sql:13)
- receipt_warehouse_snapshots → goods_receipts (database/010_receipt_warehouses.sql:11)
- receipt_xml_sources → goods_receipts (database/079_receipt_xml.sql:15)
- serial_units → goods_receipts (database/009_serial_units.sql:28)
- serial_units → goods_receipts (database/034_serial_opening_batches.sql:36)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
