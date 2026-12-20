# product_tax_versions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_tax_versions | C | backend/private/dte_tax.php | 126 |
| product_tax_versions | C | backend/private/import_products.php | 129 |
| product_tax_versions | R | backend/private/dte_tax.php | 13 |
| product_tax_versions | R | backend/private/dte_tax.php | 111 |
| product_tax_versions | R | backend/private/dte_tax.php | 124 |
| product_tax_versions | R | backend/private/dte_tax.php | 129 |

## Rutas candidatas

- [GET /dte/tax/products](../procesos/dte_tax-get-dte-tax-products-107.md)
- [POST /dte/tax/products](../procesos/dte_tax-post-dte-tax-products-114.md)
- [POST /products](../procesos/index-post-products-239.md)
- [POST /products/import](../procesos/index-post-products-import-232.md)

## Relaciones históricas de migraciones

- product_tax_versions → businesses (database/037_dte_tax_reviews.sql:19)
- product_tax_versions → products (database/037_dte_tax_reviews.sql:17)
- product_tax_versions → users (database/037_dte_tax_reviews.sql:21)

## Triggers declarados

