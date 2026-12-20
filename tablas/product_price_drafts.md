# product_price_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_price_drafts | C | backend/private/product_price_drafts.php | 100 |
| product_price_drafts | R | backend/private/product_price_drafts.php | 80 |
| product_price_drafts | R | backend/private/product_price_drafts.php | 95 |

## Rutas candidatas

- [GET /currency/product-drafts](../procesos/product_price_drafts-get-currency-product-drafts-79.md)
- [POST /currency/product-drafts](../procesos/product_price_drafts-post-currency-product-drafts-88.md)

## Relaciones históricas de migraciones

- product_price_drafts → business_uf_rates (database/039_product_price_drafts.sql:26)
- product_price_drafts → businesses (database/039_product_price_drafts.sql:24)
- product_price_drafts → products (database/039_product_price_drafts.sql:25)
- product_price_drafts → users (database/039_product_price_drafts.sql:27)

## Triggers declarados

