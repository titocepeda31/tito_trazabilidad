# product_categories

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_categories | C | backend/private/product_families.php | 64 |
| product_categories | R | backend/private/product_families.php | 21 |
| product_categories | R | backend/private/product_families.php | 33 |
| product_categories | R | backend/private/product_families.php | 35 |
| product_categories | R | backend/private/product_families.php | 71 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/product-families](../procesos/product_families-get-reports-product-families-26.md)
- [POST /reports/product-families](../procesos/product_families-post-reports-product-families-40.md)

## Relaciones históricas de migraciones

- product_categories → businesses (database/105_product_categories.sql:13)
- products → product_categories (database/105_product_categories.sql:22)

## Triggers declarados

