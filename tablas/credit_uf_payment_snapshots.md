# credit_uf_payment_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_uf_payment_snapshots | C | backend/private/credit_uf.php | 57 |
| credit_uf_payment_snapshots | R | backend/private/credit_uf.php | 37 |
| credit_uf_payment_snapshots | R | backend/private/credit_uf.php | 144 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-211.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /credit/uf/status](../procesos/credit_uf-get-credit-uf-status-137.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- credit_uf_payment_snapshots → business_uf_rates (database/045_credit_uf_ledger.sql:38)
- credit_uf_payment_snapshots → businesses (database/045_credit_uf_ledger.sql:37)
- credit_uf_payment_snapshots → credit_payments (database/045_credit_uf_ledger.sql:35)
- credit_uf_payment_snapshots → credit_uf_accounts (database/045_credit_uf_ledger.sql:36)

## Triggers declarados

