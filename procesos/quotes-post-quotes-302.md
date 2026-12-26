# POST /quotes

backend/private/quotes.php:302

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| habitual_clients | R | backend/private/quotes.php | 350 |
| products | R | backend/private/quotes.php | 357 |
| quote_items | C | backend/private/quotes.php | 358 |
| quotes | C | backend/private/quotes.php | 354 |
| quotes | R | backend/private/quotes.php | 342 |
| quotes | R | backend/private/quotes.php | 392 |
| quotes | U | backend/private/quotes.php | 386 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| products | R | backend/private/quote_commercial.php | 43 |
| quote_commercial_versions | C | backend/private/quote_commercial.php | 75 |
| quote_events | C | backend/private/quotes.php | 52 |
