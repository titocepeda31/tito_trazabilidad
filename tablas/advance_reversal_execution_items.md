# advance_reversal_execution_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | C | backend/private/advance_reversals.php | 216 |
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 113 |
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 140 |

## Rutas candidatas

- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /products/import](../procesos/index-post-products-import-232.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-480.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- advance_reversal_execution_items → advance_dispatch_items (database/104_advance_reversal_executions.sql:78)
- advance_reversal_execution_items → advance_dispatches (database/104_advance_reversal_executions.sql:77)
- advance_reversal_execution_items → advance_reversal_executions (database/104_advance_reversal_executions.sql:75)
- advance_reversal_execution_items → sale_items (database/104_advance_reversal_executions.sql:76)
- advance_reversal_execution_items → stock_movements (database/104_advance_reversal_executions.sql:79)
- advance_reversal_execution_units → advance_reversal_execution_items (database/104_advance_reversal_executions.sql:92)

## Triggers declarados

