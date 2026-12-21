# POST /stock/adjust

backend/public/index.php:482

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| products | R | backend/public/index.php | 490 |
| products | U | backend/public/index.php | 500 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| stock_movements | C | backend/private/bootstrap.php | 63 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouses | R | backend/private/warehouses.php | 143 |
