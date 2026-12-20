# POST /sales/reservations

backend/private/reservations.php:88

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| habitual_clients | R | backend/private/reservations.php | 106 |
| products | R | backend/private/reservations.php | 107 |
| serial_reservation_items | C | backend/private/reservations.php | 110 |
| serial_reservations | C | backend/private/reservations.php | 109 |
| serial_reservations | R | backend/private/reservations.php | 101 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_plans | R | backend/private/advance_reversals.php | 99 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| serial_units | R | backend/private/serials.php | 32 |
| users | R | backend/private/warehouses.php | 118 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouse_stocks | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
