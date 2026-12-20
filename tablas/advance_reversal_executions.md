# advance_reversal_executions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_executions | C | backend/private/advance_reversals.php | 213 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 92 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 108 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 113 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 140 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 176 |

## Rutas candidatas

- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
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

- advance_reversal_execution_items → advance_reversal_executions (database/104_advance_reversal_executions.sql:75)
- advance_reversal_executions → advance_reversal_plans (database/104_advance_reversal_executions.sql:55)
- advance_reversal_executions → sales (database/104_advance_reversal_executions.sql:54)
- advance_reversal_executions → users (database/104_advance_reversal_executions.sql:56)

## Triggers declarados

