# POST /stock/adjust-by-location

backend/private/pilot_completion.php:49

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| products | R | backend/private/pilot_completion.php | 76 |
| products | U | backend/private/pilot_completion.php | 93 |
| warehouse_adjustments | C | backend/private/pilot_completion.php | 73 |
| warehouse_adjustments | R | backend/private/pilot_completion.php | 118 |
| warehouse_adjustments | U | backend/private/pilot_completion.php | 110 |
| warehouse_stocks | R | backend/private/pilot_completion.php | 81 |
| warehouse_stocks | R | backend/private/pilot_completion.php | 106 |
| warehouse_stocks | U | backend/private/pilot_completion.php | 92 |
| warehouses | R | backend/private/pilot_completion.php | 81 |
| warehouses | R | backend/private/pilot_completion.php | 106 |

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
