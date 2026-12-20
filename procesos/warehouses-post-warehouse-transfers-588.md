# POST /warehouse-transfers

backend/private/warehouses.php:588

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| products | R | backend/private/warehouses.php | 623 |
| warehouse_stocks | R | backend/private/warehouses.php | 624 |
| warehouse_stocks | U | backend/private/warehouses.php | 625 |
| warehouse_transfer_items | C | backend/private/warehouses.php | 626 |
| warehouse_transfers | C | backend/private/warehouses.php | 620 |
| warehouse_transfers | R | backend/private/warehouses.php | 615 |
| warehouse_transfers | R | backend/private/warehouses.php | 656 |
| warehouses | R | backend/private/warehouses.php | 617 |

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
| serial_unit_events | C | backend/private/serials.php | 52 |
| serial_units | R | backend/private/serials.php | 32 |
| serial_units | R | backend/private/serials.php | 50 |
| serial_units | U | backend/private/serials.php | 51 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouse_stocks | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/serials.php | 53 |
