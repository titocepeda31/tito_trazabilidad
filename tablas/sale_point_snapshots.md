# sale_point_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_point_snapshots | C | backend/private/sales_points.php | 34 |
| sale_point_snapshots | R | backend/private/sales_points.php | 40 |
| sale_point_snapshots | R | backend/private/traceability.php | 69 |
| sale_point_snapshots | R | backend/private/users_sales.php | 189 |
| sale_point_snapshots | R | backend/public/index.php | 281 |

## Rutas candidatas

- [GET /sales](../procesos/index-get-sales-278.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_point_snapshots → branches (database/006_sales_points.sql:37)
- sale_point_snapshots → sales_points (database/006_sales_points.sql:36)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 25 | condicional/candidato |
| CREATE | PRIMARY | primary | (sale_id) | database/006_sales_points.sql | 25 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 26 | condicional/candidato |
| CREATE | COLUMN | sales_point_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 27 | condicional/candidato |
| CREATE | COLUMN | branch_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 28 | condicional/candidato |
| CREATE | COLUMN | terminal_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 29 | condicional/candidato |
| CREATE | COLUMN | point_code | VARCHAR(30); NOT NULL | database/006_sales_points.sql | 30 | condicional/candidato |
| CREATE | COLUMN | point_name | VARCHAR(120); NOT NULL | database/006_sales_points.sql | 31 | condicional/candidato |
| CREATE | COLUMN | branch_name | VARCHAR(120); NOT NULL | database/006_sales_points.sql | 32 | condicional/candidato |
| CREATE | COLUMN | dispatch_warehouse_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 33 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/006_sales_points.sql | 34 | condicional/candidato |
| CREATE | KEY | idx_sale_point_history | (business_id, sales_point_id, sale_id) | database/006_sales_points.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_snapshot_point | (business_id, sales_point_id) → sales_points(business_id, id) | database/006_sales_points.sql | 36 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_snapshot_branch | (business_id, branch_id) → branches(business_id, id) | database/006_sales_points.sql | 37 | condicional/candidato |
