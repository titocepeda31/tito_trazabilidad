# bank_transfer_allocations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_allocations | C | backend/private/bank_transfers.php | 323 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 67 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 75 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 81 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 96 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 161 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 176 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 270 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 276 |
| bank_transfer_allocations | U | backend/private/bank_transfers.php | 289 |

## Rutas candidatas

- [GET /credit/bank-transfers](../procesos/bank_transfers-get-credit-bank-transfers-182.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-224.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-199.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- bank_transfer_allocations → bank_transfer_batches (database/100_bank_transfer_receipts.sql:72)
- bank_transfer_allocations → bank_transfer_receipts (database/100_bank_transfer_receipts.sql:71)
- bank_transfer_allocations → businesses (database/100_bank_transfer_receipts.sql:70)
- bank_transfer_allocations → credit_accounts (database/100_bank_transfer_receipts.sql:73)
- bank_transfer_allocations → credit_payments (database/100_bank_transfer_receipts.sql:74)
- bank_transfer_allocations → users (database/100_bank_transfer_receipts.sql:67)
- bank_transfer_allocations → users (database/100_bank_transfer_receipts.sql:75)

## Triggers declarados

