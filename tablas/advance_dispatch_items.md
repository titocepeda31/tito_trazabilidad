# advance_dispatch_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatch_items | C | backend/private/advance_dispatches.php | 162 |
| advance_dispatch_items | R | backend/private/advance_dispatches.php | 63 |
| advance_dispatch_items | R | backend/private/advance_guide_document.php | 53 |
| advance_dispatch_items | R | backend/private/advance_reversals.php | 57 |
| advance_dispatch_items | R | backend/private/advance_reversals.php | 135 |
| advance_dispatch_items | R | backend/private/advance_warranties.php | 84 |
| advance_dispatch_items | R | backend/private/advance_warranties.php | 86 |
| advance_dispatch_items | R | backend/private/advance_warranties.php | 118 |

## Rutas candidatas


## Relaciones históricas de migraciones

- advance_dispatch_items → advance_dispatches (database/101_advance_dispatches.sql:51)
- advance_dispatch_items → products (database/101_advance_dispatches.sql:53)
- advance_dispatch_items → sale_items (database/101_advance_dispatches.sql:52)
- advance_dispatch_items → stock_movements (database/101_advance_dispatches.sql:54)
- advance_dispatch_units → advance_dispatch_items (database/101_advance_dispatches.sql:66)
- advance_reversal_execution_items → advance_dispatch_items (database/104_advance_reversal_executions.sql:78)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | dispatch_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 39 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 40 | condicional/candidato |
| CREATE | COLUMN | sale_item_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 41 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 42 | condicional/candidato |
| CREATE | COLUMN | stock_movement_id | BIGINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 43 | condicional/candidato |
| CREATE | COLUMN | quantity | DECIMAL(14,3); NOT NULL | database/101_advance_dispatches.sql | 44 | condicional/candidato |
| CREATE | COLUMN | pending_after | DECIMAL(14,3); NOT NULL | database/101_advance_dispatches.sql | 45 | condicional/candidato |
| CREATE | COLUMN | serial_control | TINYINT UNSIGNED; NOT NULL | database/101_advance_dispatches.sql | 46 | condicional/candidato |
| CREATE | COLUMN | known_net_cost_clp | BIGINT UNSIGNED; NULL | database/101_advance_dispatches.sql | 47 | condicional/candidato |
| CREATE | PRIMARY | primary | (dispatch_id, product_id) | database/101_advance_dispatches.sql | 48 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_dispatch_line_tenant | (business_id, dispatch_id, product_id) | database/101_advance_dispatches.sql | 49 | condicional/candidato |
| CREATE | UNIQUE | uq_adv_dispatch_movement | (stock_movement_id) | database/101_advance_dispatches.sql | 50 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id, dispatch_id) → advance_dispatches(business_id, id) | database/101_advance_dispatches.sql | 51 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_item_id) → sale_items(id) | database/101_advance_dispatches.sql | 52 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (product_id) → products(id) | database/101_advance_dispatches.sql | 53 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (stock_movement_id) → stock_movements(id) | database/101_advance_dispatches.sql | 54 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/101_advance_dispatches.sql | 55 | condicional/candidato |
| ADD | UNIQUE | uq_adv104_dispatch_item_scope | (business_id, dispatch_id, product_id, sale_item_id) | database/104_advance_reversal_executions.sql | 29 | condicional/candidato |
