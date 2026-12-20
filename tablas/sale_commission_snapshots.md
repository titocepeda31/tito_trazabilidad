# sale_commission_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_commission_snapshots | C | backend/private/users_sales.php | 111 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 33 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 37 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 44 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 45 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 46 |

## Rutas candidatas

- [GET /commissions/monthly](../procesos/commission_monthly_report-get-commissions-monthly-51.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_commission_snapshots → businesses (database/087_sale_commission_snapshots.sql:16)
- sale_commission_snapshots → quotes (database/087_sale_commission_snapshots.sql:19)
- sale_commission_snapshots → sales (database/087_sale_commission_snapshots.sql:17)
- sale_commission_snapshots → seller_commission_history (database/087_sale_commission_snapshots.sql:20)
- sale_commission_snapshots → users (database/087_sale_commission_snapshots.sql:18)

## Triggers declarados

