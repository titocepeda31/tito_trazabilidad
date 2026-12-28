# advance_reversal_execution_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_items | C | backend/private/advance_commercial_execution.php | 115 |
| advance_reversal_execution_items | C | backend/private/advance_reversals.php | 216 |
| advance_reversal_execution_items | R | backend/private/advance_commercial_execution.php | 35 |
| advance_reversal_execution_items | R | backend/private/advance_commercial_execution.php | 47 |
| advance_reversal_execution_items | R | backend/private/advance_commercial_execution.php | 54 |
| advance_reversal_execution_items | R | backend/private/advance_guide_document.php | 59 |
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 113 |
| advance_reversal_execution_items | R | backend/private/advance_reversals.php | 140 |
| advance_reversal_execution_items | R | backend/private/warranties.php | 95 |
| advance_reversal_execution_items | R | backend/private/warranties.php | 96 |

## Rutas candidatas

- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /warranties/coverages](../procesos/warranties-get-warranties-coverages-152.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /products/import](../procesos/index-post-products-import-247.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /sales](../procesos/index-post-sales-323.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-519.md)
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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/104_advance_reversal_executions.sql | 60 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/104_advance_reversal_executions.sql | 60 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 61 | condicional/candidato |
| CREATE | COLUMN | execution_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 62 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 63 | condicional/candidato |
| CREATE | COLUMN | sale_item_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 64 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 65 | condicional/candidato |
| CREATE | COLUMN | dispatch_id | BIGINT UNSIGNED; NULL | database/104_advance_reversal_executions.sql | 66 | condicional/candidato |
| CREATE | COLUMN | dispatch_key | BIGINT UNSIGNED; nulabilidad no explícita | database/104_advance_reversal_executions.sql | 67 | condicional/candidato |
| CREATE | COLUMN | cancelled_quantity | DECIMAL(14,3); NOT NULL; DEFAULT declarado | database/104_advance_reversal_executions.sql | 68 | condicional/candidato |
| CREATE | COLUMN | returned_quantity | DECIMAL(14,3); NOT NULL; DEFAULT declarado | database/104_advance_reversal_executions.sql | 69 | condicional/candidato |
| CREATE | COLUMN | stock_movement_id | BIGINT UNSIGNED; NULL | database/104_advance_reversal_executions.sql | 70 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_exec_line | (execution_id, sale_item_id, dispatch_key) | database/104_advance_reversal_executions.sql | 71 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_exec_movement | (stock_movement_id) | database/104_advance_reversal_executions.sql | 72 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_exec_item_scope | (business_id, id, dispatch_id, product_id) | database/104_advance_reversal_executions.sql | 73 | condicional/candidato |
| CREATE | KEY | ix_adv_exec_sale_item | (business_id, sale_item_id) | database/104_advance_reversal_executions.sql | 74 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_item_header | (business_id, execution_id, sale_id) → advance_reversal_executions(business_id, id, sale_id) | database/104_advance_reversal_executions.sql | 75 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_item_sale | (sale_id, sale_item_id, product_id) → sale_items(sale_id, id, product_id) | database/104_advance_reversal_executions.sql | 76 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_item_dispatch | (business_id, sale_id, dispatch_id) → advance_dispatches(business_id, sale_id, id) | database/104_advance_reversal_executions.sql | 77 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_dispatch_line | (business_id, dispatch_id, product_id, sale_item_id) → advance_dispatch_items(business_id, dispatch_id, product_id, sale_item_id) | database/104_advance_reversal_executions.sql | 78 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_stock_move | (business_id, sale_id, product_id, stock_movement_id) → stock_movements(business_id, sale_id, product_id, id) | database/104_advance_reversal_executions.sql | 79 | condicional/candidato |
| CREATE | CHECK | ck_adv_exec_item_kind | expresión omitida; consultar migración | database/104_advance_reversal_executions.sql | 80 | condicional/candidato |
