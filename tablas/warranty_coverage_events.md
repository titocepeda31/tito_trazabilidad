# warranty_coverage_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_coverage_events | C | backend/private/warranties.php | 116 |
| warranty_coverage_events | C | backend/private/warranties.php | 199 |
| warranty_coverage_events | R | backend/private/traceability.php | 34 |
| warranty_coverage_events | R | backend/private/warranties.php | 109 |
| warranty_coverage_events | R | backend/private/warranties.php | 152 |
| warranty_coverage_events | R | backend/private/warranties.php | 161 |

## Rutas candidatas


## Relaciones históricas de migraciones

- warranty_coverage_events → sale_warranty_coverages (database/027_warranty_coverages.sql:69)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/027_warranty_coverages.sql | 56 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/027_warranty_coverages.sql | 56 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 57 | condicional/candidato |
| CREATE | COLUMN | coverage_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 58 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/027_warranty_coverages.sql | 59 | condicional/candidato |
| CREATE | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/027_warranty_coverages.sql | 60 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(1000); NOT NULL | database/027_warranty_coverages.sql | 61 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/027_warranty_coverages.sql | 62 | condicional/candidato |
| CREATE | COLUMN | event_on | DATE; NOT NULL | database/027_warranty_coverages.sql | 63 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/027_warranty_coverages.sql | 64 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/027_warranty_coverages.sql | 65 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/027_warranty_coverages.sql | 66 | condicional/candidato |
| CREATE | UNIQUE | uq_warranty_event_request | (business_id, request_id) | database/027_warranty_coverages.sql | 67 | condicional/candidato |
| CREATE | KEY | idx_warranty_event_coverage | (business_id, coverage_id, id) | database/027_warranty_coverages.sql | 68 | condicional/candidato |
| CREATE | FOREIGN | fk_warranty_event_coverage | (coverage_id) → sale_warranty_coverages(id) | database/027_warranty_coverages.sql | 69 | condicional/candidato |
| MODIFY | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/028_warranty_review_suspensions.sql | 11 | declarado |
| ADD | COLUMN | details_json | TEXT; NULL | database/028_warranty_review_suspensions.sql | 12 | condicional/candidato |
