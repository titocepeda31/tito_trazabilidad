# sale_point_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_point_snapshots | C | backend/private/sales_points.php | 34 |
| sale_point_snapshots | R | backend/private/sales_points.php | 40 |
| sale_point_snapshots | R | backend/private/traceability.php | 69 |
| sale_point_snapshots | R | backend/private/users_sales.php | 189 |
| sale_point_snapshots | R | backend/public/index.php | 281 |

## Rutas candidatas

- [GET /sales](../procesos/index-get-sales-278.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_point_snapshots → branches (database/006_sales_points.sql:37)
- sale_point_snapshots → sales_points (database/006_sales_points.sql:36)

## Triggers declarados

