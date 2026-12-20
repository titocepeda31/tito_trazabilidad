# quote_advance_movements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_advance_movements | C | backend/private/quotes.php | 127 |
| quote_advance_movements | R | backend/private/bank_reconciliation.php | 35 |
| quote_advance_movements | R | backend/private/bank_reconciliation.php | 36 |
| quote_advance_movements | R | backend/private/bank_transfers.php | 82 |
| quote_advance_movements | R | backend/private/bank_transfers.php | 97 |
| quote_advance_movements | R | backend/private/credit_operations.php | 147 |
| quote_advance_movements | R | backend/private/credit_operations.php | 148 |
| quote_advance_movements | R | backend/private/credit_operations.php | 214 |
| quote_advance_movements | R | backend/private/credit_operations.php | 215 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 93 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 94 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 121 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 122 |
| quote_advance_movements | R | backend/private/quote_advance_uf.php | 32 |
| quote_advance_movements | R | backend/private/quotes.php | 86 |
| quote_advance_movements | R | backend/private/quotes.php | 114 |
| quote_advance_movements | R | backend/private/quotes.php | 241 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-224.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- cash_movements → quote_advance_movements (database/025_quote_advances.sql:40)
- quote_advance_movements → cash_sessions (database/025_quote_advances.sql:22)
- quote_advance_movements → habitual_clients (database/025_quote_advances.sql:20)
- quote_advance_movements → quotes (database/025_quote_advances.sql:19)
- quote_advance_movements → users (database/025_quote_advances.sql:21)
- quote_advance_uf_snapshots → quote_advance_movements (database/044_quote_advance_uf_snapshots.sql:16)

## Triggers declarados

