# sales_points

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sales_points | C | backend/private/sales_points.php | 59 |
| sales_points | R | backend/private/organization.php | 79 |
| sales_points | R | backend/private/pilot_setup.php | 22 |
| sales_points | R | backend/private/pilot_setup.php | 24 |
| sales_points | R | backend/private/sales_points.php | 17 |
| sales_points | R | backend/private/sales_points.php | 40 |
| sales_points | U | backend/private/sales_points.php | 64 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_point_snapshots → sales_points (database/006_sales_points.sql:36)
- sales_point_terminals → sales_points (database/006_sales_points.sql:22)
- sales_points → branches (database/006_sales_points.sql:14)

## Triggers declarados

