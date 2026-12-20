# POST /sales/discount-approve

backend/private/discount_approvals.php:87

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| discount_authorization_failures | C | backend/private/discount_approvals.php | 107 |
| discount_authorization_failures | R | backend/private/discount_approvals.php | 101 |
| products | R | backend/private/discount_approvals.php | 115 |
| sale_discount_approvals | C | backend/private/discount_approvals.php | 140 |
| sales | R | backend/private/discount_approvals.php | 136 |
| users | R | backend/private/discount_approvals.php | 104 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| products | R | backend/private/quote_commercial.php | 43 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
