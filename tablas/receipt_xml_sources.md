# receipt_xml_sources

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| receipt_xml_sources | C | backend/private/receipt_xml.php | 120 |
| receipt_xml_sources | R | backend/private/advance_dispatches.php | 105 |
| receipt_xml_sources | R | backend/private/receipt_xml.php | 72 |
| receipt_xml_sources | R | backend/private/receipts.php | 69 |

## Rutas candidatas

- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)
- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)

## Relaciones históricas de migraciones

- receipt_xml_sources → businesses (database/079_receipt_xml.sql:16)
- receipt_xml_sources → goods_receipts (database/079_receipt_xml.sql:15)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | receipt_id | BIGINT UNSIGNED; NOT NULL | database/079_receipt_xml.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (receipt_id) | database/079_receipt_xml.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/079_receipt_xml.sql | 4 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/079_receipt_xml.sql | 5 | condicional/candidato |
| CREATE | COLUMN | recipient_rut | VARCHAR(16); NOT NULL | database/079_receipt_xml.sql | 6 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/079_receipt_xml.sql | 7 | condicional/candidato |
| CREATE | COLUMN | folio | VARCHAR(12); NOT NULL | database/079_receipt_xml.sql | 8 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/079_receipt_xml.sql | 9 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/079_receipt_xml.sql | 10 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NOT NULL | database/079_receipt_xml.sql | 11 | condicional/candidato |
| CREATE | COLUMN | mapping_json | MEDIUMTEXT; NOT NULL | database/079_receipt_xml.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/079_receipt_xml.sql | 13 | condicional/candidato |
| CREATE | UNIQUE | uq_receipt_xml_document | (business_id, issuer_rut, document_type, folio) | database/079_receipt_xml.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (receipt_id) → goods_receipts(id) | database/079_receipt_xml.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/079_receipt_xml.sql | 16 | condicional/candidato |
