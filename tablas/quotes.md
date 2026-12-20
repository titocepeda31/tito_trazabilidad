# quotes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quotes | C | backend/private/quotes.php | 301 |
| quotes | R | backend/private/commercial_prices.php | 37 |
| quotes | R | backend/private/dashboard_operations.php | 27 |
| quotes | R | backend/private/dashboard_operations.php | 30 |
| quotes | R | backend/private/dashboard_operations.php | 33 |
| quotes | R | backend/private/dte_dispatch_guides.php | 40 |
| quotes | R | backend/private/habitual_credit.php | 157 |
| quotes | R | backend/private/habitual_credit.php | 160 |
| quotes | R | backend/private/habitual_credit.php | 166 |
| quotes | R | backend/private/management_dashboard.php | 93 |
| quotes | R | backend/private/management_dashboard.php | 95 |
| quotes | R | backend/private/quotes.php | 44 |
| quotes | R | backend/private/quotes.php | 141 |
| quotes | R | backend/private/quotes.php | 148 |
| quotes | R | backend/private/quotes.php | 205 |
| quotes | R | backend/private/quotes.php | 212 |
| quotes | R | backend/private/quotes.php | 289 |
| quotes | R | backend/private/quotes.php | 339 |
| quotes | R | backend/private/users_sales.php | 96 |
| quotes | U | backend/private/quotes.php | 333 |
| quotes | U | backend/private/quotes.php | 387 |
| quotes | U | backend/private/quotes.php | 412 |
| quotes | U | backend/private/quotes.php | 421 |
| quotes | U | backend/private/quotes.php | 465 |
| quotes | U | backend/private/quotes.php | 488 |
| quotes | U | backend/private/quotes.php | 509 |
| quotes | U | backend/private/quotes.php | 714 |

## Rutas candidatas

- [GET /quotes](../procesos/quotes-get-quotes-203.md)
- [GET /quotes/followups](../procesos/quotes-get-quotes-followups-135.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /products](../procesos/index-post-products-239.md)
- [POST /quotes](../procesos/quotes-post-quotes-249.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- credit_payments → quotes (database/025_quote_advances.sql:31)
- quote_advance_movements → quotes (database/025_quote_advances.sql:19)
- quote_advance_uf_snapshots → quotes (database/044_quote_advance_uf_snapshots.sql:18)
- quote_commercial_versions → quotes (database/041_quote_commercial_versions.sql:22)
- quote_dispatches → quotes (database/021_quote_partial_dispatch.sql:25)
- quote_events → quotes (database/018_quote_workflow.sql:21)
- quote_followups → quotes (database/023_quote_followups.sql:27)
- sale_commercial_snapshots → quotes (database/042_sale_commercial_snapshots.sql:23)
- sale_commission_snapshots → quotes (database/087_sale_commission_snapshots.sql:19)
- serial_reservations → quotes (database/019_quote_reservations.sql:13)

## Triggers declarados

