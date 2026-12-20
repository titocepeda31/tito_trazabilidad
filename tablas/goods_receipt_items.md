# goods_receipt_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| goods_receipt_items | C | backend/private/receipts.php | 182 |
| goods_receipt_items | R | backend/private/inventory_reports.php | 63 |
| goods_receipt_items | R | backend/private/receipts.php | 47 |
| goods_receipt_items | R | backend/private/receipts.php | 55 |
| goods_receipt_items | R | backend/private/receipts.php | 66 |

## Rutas candidatas

- [GET /receipts](../procesos/receipts-get-receipts-52.md)
- [GET /receipts/supplier-costs](../procesos/receipts-get-receipts-supplier-costs-39.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
