# product_commercial_prices

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_commercial_prices | C | backend/private/commercial_prices.php | 49 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 56 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 128 |

## Rutas candidatas

- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /currency/operation-preview](../procesos/commercial_prices-post-currency-operation-preview-91.md)
- [POST /products](../procesos/index-post-products-239.md)
- [POST /products/import](../procesos/index-post-products-import-232.md)
- [POST /quotes](../procesos/quotes-post-quotes-249.md)
- [POST /quotes/commercial-preview](../procesos/quote_commercial-post-quotes-commercial-preview-90.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /sales/commercial-preview](../procesos/direct_commercial_sales-post-sales-commercial-preview-101.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-83.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)

## Relaciones históricas de migraciones

- product_commercial_prices → business_uf_rates (database/040_product_commercial_prices.sql:25)
- product_commercial_prices → businesses (database/040_product_commercial_prices.sql:23)
- product_commercial_prices → products (database/040_product_commercial_prices.sql:24)
- product_commercial_prices → users (database/040_product_commercial_prices.sql:26)

## Triggers declarados

