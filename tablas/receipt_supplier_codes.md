# receipt_supplier_codes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| receipt_supplier_codes | C | backend/private/receipt_xml.php | 108 |
| receipt_supplier_codes | R | backend/private/receipt_xml.php | 107 |
| receipt_supplier_codes | R | backend/private/receipt_xml.php | 180 |

## Rutas candidatas

- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)

## Relaciones históricas de migraciones

- receipt_supplier_codes → businesses (database/079_receipt_xml.sql:26)
- receipt_supplier_codes → products (database/079_receipt_xml.sql:28)
- receipt_supplier_codes → suppliers (database/079_receipt_xml.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/079_receipt_xml.sql | 19 | condicional/candidato |
| CREATE | COLUMN | supplier_id | BIGINT UNSIGNED; NOT NULL | database/079_receipt_xml.sql | 20 | condicional/candidato |
| CREATE | COLUMN | code_type | VARCHAR(20); NOT NULL | database/079_receipt_xml.sql | 21 | condicional/candidato |
| CREATE | COLUMN | code_value | VARCHAR(80); NOT NULL | database/079_receipt_xml.sql | 22 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/079_receipt_xml.sql | 23 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/079_receipt_xml.sql | 24 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id, supplier_id, code_type, code_value) | database/079_receipt_xml.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/079_receipt_xml.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (supplier_id) → suppliers(id) | database/079_receipt_xml.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (product_id) → products(id) | database/079_receipt_xml.sql | 28 | condicional/candidato |
