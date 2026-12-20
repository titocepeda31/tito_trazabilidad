# bank_transfer_sale_references

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_sale_references | C | backend/private/bank_transfers.php | 124 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 84 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 99 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 144 |

## Rutas candidatas

- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-224.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- bank_transfer_sale_references → businesses (database/100_bank_transfer_receipts.sql:87)
- bank_transfer_sale_references → sales (database/100_bank_transfer_receipts.sql:86)
- bank_transfer_sale_references → users (database/100_bank_transfer_receipts.sql:88)

## Triggers declarados

