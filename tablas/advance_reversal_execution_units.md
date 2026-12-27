# advance_reversal_execution_units

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_reversal_execution_units | C | backend/private/advance_commercial_execution.php | 118 |
| advance_reversal_execution_units | R | backend/private/advance_commercial_execution.php | 47 |
| advance_reversal_execution_units | R | backend/private/advance_commercial_execution.php | 54 |
| advance_reversal_execution_units | R | backend/private/advance_reversals.php | 117 |
| advance_reversal_execution_units | R | backend/private/advance_reversals.php | 149 |
| advance_reversal_execution_units | R | backend/private/warranties.php | 95 |

## Rutas candidatas

- [GET /warranties/coverages](../procesos/warranties-get-warranties-coverages-152.md)

## Relaciones históricas de migraciones

- advance_reversal_execution_units → advance_dispatch_units (database/104_advance_reversal_executions.sql:93)
- advance_reversal_execution_units → advance_reversal_execution_items (database/104_advance_reversal_executions.sql:92)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 85 | condicional/candidato |
| CREATE | COLUMN | execution_item_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 86 | condicional/candidato |
| CREATE | COLUMN | dispatch_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 87 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 88 | condicional/candidato |
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/104_advance_reversal_executions.sql | 89 | condicional/candidato |
| CREATE | PRIMARY | primary | (execution_item_id, unit_id) | database/104_advance_reversal_executions.sql | 90 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_exec_returned_unit | (dispatch_id, unit_id) | database/104_advance_reversal_executions.sql | 91 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_unit_item | (business_id, execution_item_id, dispatch_id, product_id) → advance_reversal_execution_items(business_id, id, dispatch_id, product_id) | database/104_advance_reversal_executions.sql | 92 | condicional/candidato |
| CREATE | FOREIGN | fk_adv_exec_unit_dispatch | (business_id, dispatch_id, product_id, unit_id) → advance_dispatch_units(business_id, dispatch_id, product_id, unit_id) | database/104_advance_reversal_executions.sql | 93 | condicional/candidato |
