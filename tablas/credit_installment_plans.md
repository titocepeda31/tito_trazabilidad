# credit_installment_plans

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_installment_plans | C | backend/private/credit_installments.php | 58 |
| credit_installment_plans | R | backend/private/credit_installments.php | 88 |
| credit_installment_plans | R | backend/private/credit_refund_allocations.php | 13 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-211.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)

## Relaciones históricas de migraciones

- credit_installment_plans → businesses (database/091_credit_installment_plans.sql:15)
- credit_installment_plans → credit_accounts (database/091_credit_installment_plans.sql:13)
- credit_installment_plans → credit_payments (database/091_credit_installment_plans.sql:14)
- credit_installment_plans → users (database/091_credit_installment_plans.sql:16)

## Triggers declarados

