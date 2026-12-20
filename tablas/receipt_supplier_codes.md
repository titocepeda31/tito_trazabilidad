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

