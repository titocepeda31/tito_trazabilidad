# sales_point_terminals

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sales_point_terminals | C/U | backend/private/sales_points.php | 86 |
| sales_point_terminals | D | backend/private/sales_points.php | 87 |
| sales_point_terminals | R | backend/private/pilot_setup.php | 24 |
| sales_point_terminals | R | backend/private/sales_points.php | 29 |
| sales_point_terminals | R | backend/private/sales_points.php | 40 |
| sales_point_terminals | R | backend/private/sales_points.php | 42 |
| sales_point_terminals | R | backend/private/sales_points.php | 63 |
| sales_point_terminals | R | backend/private/sales_points.php | 80 |
| sales_point_terminals | R | backend/private/warehouses.php | 336 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- sales_point_terminals → pos_terminals (database/006_sales_points.sql:21)
- sales_point_terminals → sales_points (database/006_sales_points.sql:22)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | terminal_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 17 | condicional/candidato |
| CREATE | PRIMARY | primary | (terminal_id) | database/006_sales_points.sql | 17 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 18 | condicional/candidato |
| CREATE | COLUMN | sales_point_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_sales_point_terminal | (business_id, sales_point_id) | database/006_sales_points.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_sales_point_terminal | (terminal_id) → pos_terminals(id) | database/006_sales_points.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | fk_sales_point_mapping | (business_id, sales_point_id) → sales_points(business_id, id) | database/006_sales_points.sql | 22 | condicional/candidato |
