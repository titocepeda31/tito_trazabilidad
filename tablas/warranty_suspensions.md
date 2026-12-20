# warranty_suspensions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_suspensions | C | backend/private/warranties.php | 172 |
| warranty_suspensions | R | backend/private/warranties.php | 58 |
| warranty_suspensions | R | backend/private/warranties.php | 176 |
| warranty_suspensions | U | backend/private/warranties.php | 177 |

## Rutas candidatas


## Relaciones históricas de migraciones

- warranty_suspensions → sale_warranty_coverages (database/028_warranty_review_suspensions.sql:25)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/028_warranty_review_suspensions.sql | 15 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/028_warranty_review_suspensions.sql | 15 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/028_warranty_review_suspensions.sql | 16 | condicional/candidato |
| CREATE | COLUMN | coverage_id | BIGINT UNSIGNED; NOT NULL | database/028_warranty_review_suspensions.sql | 17 | condicional/candidato |
| CREATE | COLUMN | starts_on | DATE; NOT NULL | database/028_warranty_review_suspensions.sql | 18 | condicional/candidato |
| CREATE | COLUMN | resumed_on | DATE; NULL | database/028_warranty_review_suspensions.sql | 19 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/028_warranty_review_suspensions.sql | 20 | condicional/candidato |
| CREATE | COLUMN | resumed_by | BIGINT UNSIGNED; NULL | database/028_warranty_review_suspensions.sql | 21 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/028_warranty_review_suspensions.sql | 22 | condicional/candidato |
| CREATE | KEY | idx_warranty_suspension_coverage | (business_id, coverage_id, id) | database/028_warranty_review_suspensions.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | fk_warranty_suspension_coverage | (coverage_id) → sale_warranty_coverages(id) | database/028_warranty_review_suspensions.sql | 24 | condicional/candidato |
