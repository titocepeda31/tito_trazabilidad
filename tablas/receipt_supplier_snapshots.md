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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | receipt_id | BIGINT UNSIGNED; NOT NULL | database/008_receipt_suppliers.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (receipt_id) | database/008_receipt_suppliers.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/008_receipt_suppliers.sql | 5 | condicional/candidato |
| CREATE | COLUMN | supplier_id | BIGINT UNSIGNED; NOT NULL | database/008_receipt_suppliers.sql | 6 | condicional/candidato |
| CREATE | COLUMN | supplier_name | VARCHAR(150); NOT NULL | database/008_receipt_suppliers.sql | 7 | condicional/candidato |
| CREATE | COLUMN | tax_country | VARCHAR(2); NOT NULL | database/008_receipt_suppliers.sql | 8 | condicional/candidato |
| CREATE | COLUMN | tax_id | VARCHAR(50); NULL | database/008_receipt_suppliers.sql | 9 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/008_receipt_suppliers.sql | 10 | condicional/candidato |
| CREATE | KEY | idx_receipt_supplier_history | (business_id, supplier_id, receipt_id) | database/008_receipt_suppliers.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | fk_receipt_supplier_catalog | (business_id, supplier_id) → suppliers(business_id, id) | database/008_receipt_suppliers.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | fk_receipt_supplier_receipt | (receipt_id) → goods_receipts(id) | database/008_receipt_suppliers.sql | 13 | condicional/candidato |
