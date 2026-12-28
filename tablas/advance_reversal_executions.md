# advance_reversal_executions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_executions | C | backend/private/advance_commercial_execution.php | 99 |
| advance_reversal_executions | C | backend/private/advance_reversals.php | 213 |
| advance_reversal_executions | R | backend/private/advance_commercial_execution.php | 14 |
| advance_reversal_executions | R | backend/private/advance_commercial_execution.php | 25 |
| advance_reversal_executions | R | backend/private/advance_commercial_execution.php | 66 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 92 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 99 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 108 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 113 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 140 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 176 |
| advance_reversal_executions | R | backend/private/advance_reversals.php | 286 |

## Rutas candidatas

- [GET /returns](../procesos/customer_returns-get-returns-13.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /products/import](../procesos/index-post-products-import-248.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /sales](../procesos/index-post-sales-324.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-520.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- advance_reversal_execution_items → advance_reversal_executions (database/104_advance_reversal_executions.sql:75)
- advance_reversal_executions → advance_reversal_plans (database/104_advance_reversal_executions.sql:55)
- advance_reversal_executions → sales (database/104_advance_reversal_executions.sql:54)
- advance_reversal_executions → users (database/104_advance_reversal_executions.sql:56)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/104_advance_reversal_executions.sql | 42 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/104_advance_reversal_executions.sql | 42 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 43 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 44 | condicional/candidato |
| CREATE | COLUMN | plan_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 45 | condicional/candidato |
| CREATE | COLUMN | executed_by | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 46 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/104_advance_reversal_executions.sql | 47 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/104_advance_reversal_executions.sql | 48 | condicional/candidato |
| CREATE | COLUMN | snapshot_sha256 | CHAR(64); NOT NULL | database/104_advance_reversal_executions.sql | 49 | condicional/candidato |
| CREATE | COLUMN | executed_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/104_advance_reversal_executions.sql | 50 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_exec_plan | (plan_id) | database/104_advance_reversal_executions.sql | 51 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_exec_request | (business_id, request_id) | database/104_advance_reversal_executions.sql | 52 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_exec_scope | (business_id, id, sale_id) | database/104_advance_reversal_executions.sql | 53 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_sale | (business_id, sale_id) → sales(business_id, id) | database/104_advance_reversal_executions.sql | 54 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_plan | (business_id, plan_id, sale_id) → advance_reversal_plans(business_id, id, sale_id) | database/104_advance_reversal_executions.sql | 55 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_actor | (business_id, executed_by) → users(business_id, id) | database/104_advance_reversal_executions.sql | 56 | condicional/candidato |
