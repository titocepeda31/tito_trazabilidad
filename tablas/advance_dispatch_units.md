# advance_dispatch_units

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatch_units | C | backend/private/advance_dispatches.php | 145 |
| advance_dispatch_units | R | backend/private/advance_dispatches.php | 51 |
| advance_dispatch_units | R | backend/private/advance_reversals.php | 64 |
| advance_dispatch_units | R | backend/private/advance_reversals.php | 150 |
| advance_dispatch_units | R | backend/private/advance_warranties.php | 88 |
| advance_dispatch_units | R | backend/private/advance_warranties.php | 89 |

## Rutas candidatas


## Relaciones históricas de migraciones

- advance_dispatch_units → advance_dispatch_items (database/101_advance_dispatches.sql:66)
- advance_dispatch_units → serial_units (database/101_advance_dispatches.sql:67)
- advance_reversal_execution_units → advance_dispatch_units (database/104_advance_reversal_executions.sql:93)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | dispatch_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 59 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 60 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 61 | condicional/candidato |
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 62 | condicional/candidato |
| CREATE | COLUMN | serial_number | VARCHAR(120); NOT NULL | database/101_advance_dispatches.sql | 63 | condicional/candidato |
| CREATE | COLUMN | net_cost_clp | BIGINT UNSIGNED; NULL | database/101_advance_dispatches.sql | 64 | condicional/candidato |
| CREATE | PRIMARY | primary | (dispatch_id, unit_id) | database/101_advance_dispatches.sql | 65 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id, dispatch_id, product_id) → advance_dispatch_items(business_id, dispatch_id, product_id) | database/101_advance_dispatches.sql | 66 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (unit_id) → serial_units(id) | database/101_advance_dispatches.sql | 67 | condicional/candidato |
| ADD | UNIQUE | uq_adv104_dispatch_unit_scope | (business_id, dispatch_id, product_id, unit_id) | database/104_advance_reversal_executions.sql | 33 | condicional/candidato |
