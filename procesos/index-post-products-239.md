# POST /products

backend/public/index.php:239

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| products | C | backend/public/index.php | 265 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| product_commercial_prices | C | backend/private/commercial_prices.php | 49 |
| product_tax_versions | R | backend/private/dte_tax.php | 13 |
| products | R | backend/private/product_labels.php | 9 |
| quote_items | R | backend/private/commercial_prices.php | 37 |
| quotes | R | backend/private/commercial_prices.php | 37 |
| stock_movements | C | backend/private/bootstrap.php | 63 |
