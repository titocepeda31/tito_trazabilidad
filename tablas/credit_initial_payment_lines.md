# credit_initial_payment_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_initial_payment_lines | C | backend/private/credit_mixed_initial.php | 23 |
| credit_initial_payment_lines | R | backend/private/credit_mixed_initial.php | 37 |
| credit_initial_payment_lines | R | backend/private/credit_refund_allocations.php | 23 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-211.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-199.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)

## Relaciones históricas de migraciones

- credit_initial_payment_lines → businesses (database/096_credit_initial_payment_lines.sql:12)
- credit_initial_payment_lines → credit_accounts (database/096_credit_initial_payment_lines.sql:13)
- credit_initial_payment_lines → credit_payments (database/096_credit_initial_payment_lines.sql:11)

## Triggers declarados

