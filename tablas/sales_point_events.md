# sales_point_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sales_point_events | C | backend/private/sales_points.php | 13 |

## Rutas candidatas


## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/006_sales_points.sql | 40 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/006_sales_points.sql | 40 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 41 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/006_sales_points.sql | 42 | condicional/candidato |
| CREATE | COLUMN | event_type | VARCHAR(40); NOT NULL | database/006_sales_points.sql | 43 | condicional/candidato |
| CREATE | COLUMN | sales_point_id | BIGINT UNSIGNED; NULL | database/006_sales_points.sql | 44 | condicional/candidato |
| CREATE | COLUMN | terminal_id | BIGINT UNSIGNED; NULL | database/006_sales_points.sql | 45 | condicional/candidato |
| CREATE | COLUMN | details | TEXT; NOT NULL | database/006_sales_points.sql | 46 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/006_sales_points.sql | 47 | condicional/candidato |
| CREATE | KEY | idx_sales_point_events | (business_id, id) | database/006_sales_points.sql | 48 | condicional/candidato |
