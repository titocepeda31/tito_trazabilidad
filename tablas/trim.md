# trim

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| trim | R | backend/private/receipt_xml.php | 74 |
| trim | R | backend/private/receipt_xml.php | 135 |

## Rutas candidatas

- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)
- [POST /receipts/xml/supplier](../procesos/receipt_xml-post-receipts-xml-supplier-149.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
