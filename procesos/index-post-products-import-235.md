# POST /products/import

backend/public/index.php:235

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| business_currency_settings | R | backend/private/currency_units.php | 27 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| business_uf_rates | R | backend/private/import_products.php | 120 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| dte_config_versions | R | backend/private/dte.php | 12 |
| product_commercial_prices | C | backend/private/commercial_prices.php | 49 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| product_import_chunks | C | backend/private/import_products.php | 143 |
| product_import_chunks | R | backend/private/import_products.php | 85 |
| product_import_chunks | R | backend/private/import_products.php | 99 |
| product_import_chunks | U | backend/private/import_products.php | 218 |
| product_tax_versions | C | backend/private/import_products.php | 129 |
| product_tax_versions | R | backend/private/dte_tax.php | 13 |
| products | C | backend/private/import_products.php | 146 |
| products | R | backend/private/import_products.php | 145 |
| products | R | backend/private/import_products.php | 167 |
| products | R | backend/private/product_labels.php | 9 |
| products | R | backend/private/warehouses.php | 187 |
| products | U | backend/private/import_products.php | 149 |
| products | U | backend/private/warehouses.php | 218 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| stock_movements | C | backend/private/bootstrap.php | 63 |
| warehouse_stocks | R | backend/private/import_products.php | 150 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouse_stocks | R | backend/private/warehouses.php | 193 |
| warehouse_stocks | R | backend/private/warehouses.php | 230 |
| warehouse_stocks | U | backend/private/warehouses.php | 217 |
| warehouses | R | backend/private/import_products.php | 133 |
| warehouses | R | backend/private/import_products.php | 136 |
| warehouses | R | backend/private/warehouses.php | 193 |
