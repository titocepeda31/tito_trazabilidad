# POST /serials/opening

backend/private/serial_opening.php:34

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| products | R | backend/private/serial_opening.php | 45 |
| serial_opening_batches | C | backend/private/serial_opening.php | 51 |
| serial_opening_batches | R | backend/private/serial_opening.php | 42 |
| serial_unit_events | C | backend/private/serial_opening.php | 54 |
| serial_units | C | backend/private/serial_opening.php | 53 |
| warehouses | R | backend/private/serial_opening.php | 46 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| products | R | backend/private/serial_opening.php | 8 |
| products | R | backend/private/warehouses.php | 187 |
| products | U | backend/private/warehouses.php | 218 |
| sale_items | R | backend/private/serial_opening.php | 13 |
| sales | R | backend/private/serial_opening.php | 13 |
| serial_product_controls | R | backend/private/serial_opening.php | 8 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| serial_units | R | backend/private/serial_opening.php | 12 |
| serial_units | R | backend/private/serial_opening.php | 15 |
| serial_units | R | backend/private/serials.php | 32 |
| stock_movements | C | backend/private/bootstrap.php | 63 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouse_stocks | R | backend/private/serials.php | 30 |
| warehouse_stocks | R | backend/private/warehouses.php | 193 |
| warehouse_stocks | R | backend/private/warehouses.php | 230 |
| warehouse_stocks | U | backend/private/warehouses.php | 217 |
| warehouses | R | backend/private/serial_opening.php | 10 |
| warehouses | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/warehouses.php | 193 |
