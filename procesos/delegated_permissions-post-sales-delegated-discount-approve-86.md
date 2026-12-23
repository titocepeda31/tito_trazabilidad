# POST /sales/delegated-discount-approve

backend/private/delegated_permissions.php:86

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_discount_approvals | C | backend/private/delegated_permissions.php | 100 |
| sales | R | backend/private/delegated_permissions.php | 96 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| onesignal_push_subscriptions | R | backend/private/delegated_permissions.php | 31 |
| pos_staff_events | C | backend/private/delegated_permissions.php | 24 |
| pos_staff_permissions | R | backend/private/delegated_permissions.php | 13 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| products | R | backend/private/quote_commercial.php | 43 |
| products | R | backend/private/remote_discount_requests.php | 38 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| users | R | backend/private/delegated_permissions.php | 13 |
| users | R | backend/private/delegated_permissions.php | 31 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
