# credit_uf_accounts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_uf_accounts | C | backend/private/credit_uf.php | 26 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 32 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 67 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 109 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 114 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 141 |
| credit_uf_accounts | R | backend/private/monthly_collections.php | 30 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-211.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /credit/uf/status](../procesos/credit_uf-get-credit-uf-status-137.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-199.md)
- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- credit_uf_accounts → business_uf_rates (database/045_credit_uf_ledger.sql:18)
- credit_uf_accounts → businesses (database/045_credit_uf_ledger.sql:16)
- credit_uf_accounts → credit_accounts (database/045_credit_uf_ledger.sql:15)
- credit_uf_accounts → sale_commercial_snapshots (database/045_credit_uf_ledger.sql:17)
- credit_uf_accounts → users (database/045_credit_uf_ledger.sql:19)
- credit_uf_payment_snapshots → credit_uf_accounts (database/045_credit_uf_ledger.sql:36)

## Triggers declarados

