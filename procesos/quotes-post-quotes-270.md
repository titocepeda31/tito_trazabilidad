# POST /quotes

backend/private/quotes.php:270

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| habitual_clients | R | backend/private/quotes.php | 318 |
| products | R | backend/private/quotes.php | 325 |
| quote_items | C | backend/private/quotes.php | 326 |
| quotes | C | backend/private/quotes.php | 322 |
| quotes | R | backend/private/quotes.php | 310 |
| quotes | R | backend/private/quotes.php | 360 |
| quotes | U | backend/private/quotes.php | 354 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| products | R | backend/private/quote_commercial.php | 43 |
| quote_commercial_versions | C | backend/private/quote_commercial.php | 75 |
| quote_events | C | backend/private/quotes.php | 51 |
