# bank_transfer_receipts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_receipts | C | backend/private/bank_transfers.php | 254 |
| bank_transfer_receipts | R | backend/private/bank_reconciliation.php | 58 |
| bank_transfer_receipts | R | backend/private/bank_reconciliation.php | 104 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 129 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 142 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 161 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 175 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 208 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 229 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 239 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 240 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 275 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 305 |
| bank_transfer_receipts | R | backend/private/credit_operations.php | 145 |
| bank_transfer_receipts | R | backend/private/credit_operations.php | 212 |
| bank_transfer_receipts | R | backend/private/monthly_collections.php | 92 |
| bank_transfer_receipts | R | backend/private/monthly_collections.php | 119 |

## Rutas candidatas

- [GET /credit/bank-transfers](../procesos/bank_transfers-get-credit-bank-transfers-182.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-224.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-199.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- bank_transfer_allocations → bank_transfer_receipts (database/100_bank_transfer_receipts.sql:71)
- bank_transfer_batches → bank_transfer_receipts (database/100_bank_transfer_receipts.sql:48)
- bank_transfer_receipts → bank_statement_entries (database/100_bank_transfer_receipts.sql:30)
- bank_transfer_receipts → businesses (database/100_bank_transfer_receipts.sql:28)
- bank_transfer_receipts → habitual_clients (database/100_bank_transfer_receipts.sql:31)
- bank_transfer_receipts → users (database/100_bank_transfer_receipts.sql:29)
- bank_transfer_receipts → users (database/100_bank_transfer_receipts.sql:32)

## Triggers declarados

