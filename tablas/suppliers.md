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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/007_origin_catalog.sql | 29 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/007_origin_catalog.sql | 29 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 30 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(150); NOT NULL | database/007_origin_catalog.sql | 31 | condicional/candidato |
| CREATE | COLUMN | tax_id | VARCHAR(50); NULL | database/007_origin_catalog.sql | 32 | condicional/candidato |
| CREATE | COLUMN | tax_country | VARCHAR(2); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 33 | condicional/candidato |
| CREATE | COLUMN | contact_name | VARCHAR(120); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 34 | condicional/candidato |
| CREATE | COLUMN | email | VARCHAR(160); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 35 | condicional/candidato |
| CREATE | COLUMN | phone | VARCHAR(40); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 36 | condicional/candidato |
| CREATE | COLUMN | address | VARCHAR(200); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 37 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 38 | condicional/candidato |
| CREATE | UNIQUE | uq_supplier_name | (business_id, name) | database/007_origin_catalog.sql | 39 | condicional/candidato |
| CREATE | UNIQUE | uq_supplier_tax | (business_id, tax_country, tax_id) | database/007_origin_catalog.sql | 40 | condicional/candidato |
| CREATE | UNIQUE | uq_supplier_tenant | (business_id, id) | database/007_origin_catalog.sql | 41 | condicional/candidato |
| CREATE | FOREIGN | fk_supplier_business | (business_id) → businesses(id) | database/007_origin_catalog.sql | 42 | condicional/candidato |
