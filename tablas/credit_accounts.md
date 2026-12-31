# credit_accounts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_accounts | C | backend/private/habitual_credit.php | 404 |
| credit_accounts | C | backend/private/quotes.php | 833 |
| credit_accounts | R | backend/private/bank_reconciliation.php | 33 |
| credit_accounts | R | backend/private/bank_reconciliation.php | 43 |
| credit_accounts | R | backend/private/bank_reconciliation.php | 51 |
| credit_accounts | R | backend/private/bank_transfers.php | 108 |
| credit_accounts | R | backend/private/bank_transfers.php | 184 |
| credit_accounts | R | backend/private/cash_register.php | 306 |
| credit_accounts | R | backend/private/catalog_maintenance.php | 90 |
| credit_accounts | R | backend/private/credit_operations.php | 61 |
| credit_accounts | R | backend/private/credit_operations.php | 71 |
| credit_accounts | R | backend/private/credit_operations.php | 139 |
| credit_accounts | R | backend/private/credit_operations.php | 142 |
| credit_accounts | R | backend/private/credit_operations.php | 196 |
| credit_accounts | R | backend/private/credit_operations.php | 197 |
| credit_accounts | R | backend/private/credit_operations.php | 241 |
| credit_accounts | R | backend/private/credit_operations.php | 268 |
| credit_accounts | R | backend/private/credit_operations.php | 274 |
| credit_accounts | R | backend/private/credit_uf.php | 22 |
| credit_accounts | R | backend/private/credit_uf.php | 154 |
| credit_accounts | R | backend/private/customer_returns.php | 64 |
| credit_accounts | R | backend/private/customer_returns.php | 98 |
| credit_accounts | R | backend/private/customer_returns.php | 105 |
| credit_accounts | R | backend/private/customer_returns.php | 232 |
| credit_accounts | R | backend/private/dashboard_profit.php | 46 |
| credit_accounts | R | backend/private/dte.php | 99 |
| credit_accounts | R | backend/private/dte.php | 117 |
| credit_accounts | R | backend/private/dte_card_policy.php | 71 |
| credit_accounts | R | backend/private/dte_card_policy.php | 85 |
| credit_accounts | R | backend/private/dte_credit_notes.php | 20 |
| credit_accounts | R | backend/private/dte_credit_notes.php | 32 |
| credit_accounts | R | backend/private/dte_debit_notes.php | 71 |
| credit_accounts | R | backend/private/dte_dispatch_guides.php | 44 |
| credit_accounts | R | backend/private/dte_nd_emission.php | 47 |
| credit_accounts | R | backend/private/dte_registry.php | 101 |
| credit_accounts | R | backend/private/dte_return_credit.php | 15 |
| credit_accounts | R | backend/private/dte_sale_issue.php | 14 |
| credit_accounts | R | backend/private/dte_sale_issue.php | 27 |
| credit_accounts | R | backend/private/dte_sale_test.php | 111 |
| credit_accounts | R | backend/private/habitual_credit.php | 75 |
| credit_accounts | R | backend/private/habitual_credit.php | 157 |
| credit_accounts | R | backend/private/habitual_credit.php | 172 |
| credit_accounts | R | backend/private/habitual_credit.php | 308 |
| credit_accounts | R | backend/private/habitual_credit.php | 440 |
| credit_accounts | R | backend/private/monthly_collections.php | 35 |
| credit_accounts | R | backend/private/monthly_collections.php | 86 |
| credit_accounts | R | backend/private/monthly_collections.php | 87 |
| credit_accounts | R | backend/private/monthly_collections.php | 116 |
| credit_accounts | R | backend/private/quotes.php | 311 |
| credit_accounts | R | backend/private/sales_history.php | 74 |
| credit_accounts | R | backend/private/warranties.php | 119 |
| credit_accounts | R | backend/public/index.php | 300 |
| credit_accounts | U | backend/private/credit_operations.php | 363 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/adjustments](../procesos/credit_operations-get-credit-adjustments-239.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-81.md)
- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-91.md)
- [GET /returns/search](../procesos/customer_returns-get-returns-search-85.md)
- [GET /sales/last-current](../procesos/index-get-sales-last-current-296.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- bank_transfer_allocations → credit_accounts (database/100_bank_transfer_receipts.sql:73)
- credit_cheque_collections → credit_accounts (database/099_credit_cheque_collections.sql:14)
- credit_cheques → credit_accounts (database/098_credit_cheques.sql:21)
- credit_initial_payment_lines → credit_accounts (database/096_credit_initial_payment_lines.sql:13)
- credit_installment_plans → credit_accounts (database/091_credit_installment_plans.sql:13)
- credit_refund_payment_links → credit_accounts (database/097_credit_refund_payment_links.sql:12)
- credit_uf_accounts → credit_accounts (database/045_credit_uf_ledger.sql:15)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
