# stock_movements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| stock_movements | C | backend/private/bootstrap.php | 63 |
| stock_movements | R | backend/private/advance_reservations.php | 46 |
| stock_movements | R | backend/private/inventory_reports.php | 18 |
| stock_movements | R | backend/private/inventory_reports.php | 64 |
| stock_movements | R | backend/private/inventory_reports.php | 83 |

## Rutas candidatas

- [GET /inventory/movements](../procesos/inventory_reports-get-inventory-movements-10.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /products](../procesos/index-post-products-240.md)
- [POST /products/import](../procesos/index-post-products-import-233.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /sales](../procesos/index-post-sales-289.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-481.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)

## Relaciones históricas de migraciones

- advance_dispatch_items → stock_movements (database/101_advance_dispatches.sql:54)
- advance_reversal_execution_items → stock_movements (database/104_advance_reversal_executions.sql:79)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | UNIQUE | uq_adv104_movement_scope | (business_id, sale_id, product_id, id) | database/104_advance_reversal_executions.sql | 37 | condicional/candidato |
