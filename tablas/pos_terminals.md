# pos_terminals

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| pos_terminals | C | backend/private/cash_register.php | 327 |
| pos_terminals | R | backend/private/pilot_setup.php | 23 |
| pos_terminals | R | backend/private/pilot_setup.php | 24 |
| pos_terminals | R | backend/private/sales_points.php | 42 |
| pos_terminals | R | backend/private/sales_points.php | 78 |
| pos_terminals | R | backend/private/warehouses.php | 53 |
| pos_terminals | R | backend/private/warehouses.php | 63 |
| pos_terminals | R | backend/private/warehouses.php | 102 |
| pos_terminals | R | backend/private/warehouses.php | 302 |
| pos_terminals | R | backend/private/warehouses.php | 321 |
| pos_terminals | R | backend/private/warehouses.php | 329 |
| pos_terminals | R | backend/private/warehouses.php | 343 |
| pos_terminals | R | backend/private/warehouses.php | 377 |
| pos_terminals | R | backend/private/warehouses.php | 503 |
| pos_terminals | U | backend/private/cash_register.php | 390 |
| pos_terminals | U | backend/private/warehouses.php | 77 |
| pos_terminals | U | backend/private/warehouses.php | 285 |
| pos_terminals | U | backend/private/warehouses.php | 346 |
| pos_terminals | U | backend/private/warehouses.php | 350 |
| pos_terminals | U | backend/private/warehouses.php | 353 |
| pos_terminals | U | backend/private/warehouses.php | 379 |
| pos_terminals | U | backend/private/warehouses.php | 381 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [POST /cash/drawers](../procesos/cash_register-post-cash-drawers-298.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- sales_point_terminals → pos_terminals (database/006_sales_points.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | COLUMN | registered_only | TINYINT(1); NOT NULL; DEFAULT declarado | database/081_terminal_registry.sql | 3 | condicional/candidato |
| ADD | COLUMN | archived_at | DATETIME; NULL | database/081_terminal_registry.sql | 4 | condicional/candidato |
| ADD | COLUMN | archived_by | BIGINT UNSIGNED; NULL | database/081_terminal_registry.sql | 5 | condicional/candidato |
| MODIFY | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/082_terminal_permanent.sql | 3 | declarado |
| ADD | COLUMN | cash_drawer_id | BIGINT UNSIGNED; NULL | database/083_terminal_drawers.sql | 3 | condicional/candidato |
| ADD | UNIQUE | if |  | database/083_terminal_drawers.sql | 4 | declarado |
