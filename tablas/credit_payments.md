# credit_payments

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_payments | C | backend/private/bank_transfers.php | 331 |
| credit_payments | C | backend/private/credit_cheque_collections.php | 20 |
| credit_payments | C | backend/private/credit_installments.php | 51 |
| credit_payments | C | backend/private/credit_mixed_initial.php | 22 |
| credit_payments | C | backend/private/habitual_credit.php | 457 |
| credit_payments | C | backend/private/quotes.php | 840 |
| credit_payments | C | backend/private/quotes.php | 846 |
| credit_payments | R | backend/private/bank_reconciliation.php | 51 |
| credit_payments | R | backend/private/bank_transfers.php | 84 |
| credit_payments | R | backend/private/bank_transfers.php | 90 |
| credit_payments | R | backend/private/bank_transfers.php | 95 |
| credit_payments | R | backend/private/bank_transfers.php | 105 |
| credit_payments | R | backend/private/bank_transfers.php | 169 |
| credit_payments | R | backend/private/bank_transfers.php | 184 |
| credit_payments | R | backend/private/bank_transfers.php | 286 |
| credit_payments | R | backend/private/cash_register.php | 279 |
| credit_payments | R | backend/private/credit_cheque_collections.php | 19 |
| credit_payments | R | backend/private/credit_cheques.php | 89 |
| credit_payments | R | backend/private/credit_installments.php | 88 |
| credit_payments | R | backend/private/credit_mixed_initial.php | 37 |
| credit_payments | R | backend/private/credit_operations.php | 19 |
| credit_payments | R | backend/private/credit_operations.php | 145 |
| credit_payments | R | backend/private/credit_operations.php | 150 |
| credit_payments | R | backend/private/credit_operations.php | 201 |
| credit_payments | R | backend/private/credit_refund_allocations.php | 13 |
| credit_payments | R | backend/private/credit_refund_allocations.php | 23 |
| credit_payments | R | backend/private/credit_uf.php | 37 |
| credit_payments | R | backend/private/dte.php | 114 |
| credit_payments | R | backend/private/habitual_credit.php | 78 |
| credit_payments | R | backend/private/habitual_credit.php | 157 |
| credit_payments | R | backend/private/habitual_credit.php | 269 |
| credit_payments | R | backend/private/habitual_credit.php | 445 |
| credit_payments | R | backend/private/monthly_collections.php | 35 |
| credit_payments | R | backend/private/monthly_collections.php | 103 |
| credit_payments | R | backend/private/monthly_collections.php | 120 |
| credit_payments | R | backend/private/quotes.php | 100 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-81.md)
- [GET /credit/bank-transfers](../procesos/bank_transfers-get-credit-bank-transfers-191.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-91.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-326.md)

## Relaciones históricas de migraciones

- bank_transfer_allocations → credit_payments (database/100_bank_transfer_receipts.sql:74)
- credit_cheque_collections → credit_payments (database/099_credit_cheque_collections.sql:15)
- credit_initial_payment_lines → credit_payments (database/096_credit_initial_payment_lines.sql:11)
- credit_installment_plans → credit_payments (database/091_credit_installment_plans.sql:14)
- credit_payments → quotes (database/025_quote_advances.sql:31)
- credit_refund_payment_links → credit_payments (database/097_credit_refund_payment_links.sql:13)
- credit_uf_payment_snapshots → credit_payments (database/045_credit_uf_ledger.sql:35)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | COLUMN | advance_quote_id | BIGINT UNSIGNED; NULL | database/025_quote_advances.sql | 26 | condicional/candidato |
| CREATE | INDEX | idx_credit_payment_advance | (business_id, advance_quote_id) | database/025_quote_advances.sql | 27 | condicional/candidato |
| ADD | FOREIGN | fk_credit_payment_advance | (advance_quote_id) → quotes(id) | database/025_quote_advances.sql | 30 | declarado |
