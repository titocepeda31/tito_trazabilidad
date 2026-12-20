# sales_points

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sales_points | C | backend/private/sales_points.php | 59 |
| sales_points | R | backend/private/organization.php | 79 |
| sales_points | R | backend/private/pilot_setup.php | 22 |
| sales_points | R | backend/private/pilot_setup.php | 24 |
| sales_points | R | backend/private/sales_points.php | 17 |
| sales_points | R | backend/private/sales_points.php | 40 |
| sales_points | U | backend/private/sales_points.php | 64 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_point_snapshots → sales_points (database/006_sales_points.sql:36)
- sales_point_terminals → sales_points (database/006_sales_points.sql:22)
- sales_points → branches (database/006_sales_points.sql:14)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/006_sales_points.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/006_sales_points.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 5 | condicional/candidato |
| CREATE | COLUMN | branch_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 6 | condicional/candidato |
| CREATE | COLUMN | code | VARCHAR(30); NOT NULL | database/006_sales_points.sql | 7 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(120); NOT NULL | database/006_sales_points.sql | 8 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/006_sales_points.sql | 9 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/006_sales_points.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_sales_point_code | (business_id, code) | database/006_sales_points.sql | 11 | condicional/candidato |
| CREATE | UNIQUE | uq_sales_point_tenant | (business_id, id) | database/006_sales_points.sql | 12 | condicional/candidato |
| CREATE | KEY | idx_sales_point_branch | (business_id, branch_id) | database/006_sales_points.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | fk_sales_point_branch | (business_id, branch_id) → branches(business_id, id) | database/006_sales_points.sql | 14 | condicional/candidato |
