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

