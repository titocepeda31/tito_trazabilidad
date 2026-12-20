# POST /currency/product-drafts

backend/private/product_price_drafts.php:88

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_price_drafts | C | backend/private/product_price_drafts.php | 100 |
| product_price_drafts | R | backend/private/product_price_drafts.php | 95 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| products | R | backend/private/product_price_drafts.php | 44 |
