# customer_return_assessments

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| customer_return_assessments | C | backend/private/customer_returns.php | 77 |
| customer_return_assessments | R | backend/private/customer_returns.php | 23 |
| customer_return_assessments | R | backend/private/customer_returns.php | 59 |
| customer_return_assessments | R | backend/private/habitual_credit.php | 181 |

## Rutas candidatas

- [GET /returns/assessments](../procesos/customer_returns-get-returns-assessments-21.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/014_return_assessments.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/014_return_assessments.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/014_return_assessments.sql | 4 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/014_return_assessments.sql | 5 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/014_return_assessments.sql | 6 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/014_return_assessments.sql | 7 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/014_return_assessments.sql | 8 | condicional/candidato |
| CREATE | COLUMN | outcome | VARCHAR(24); NOT NULL | database/014_return_assessments.sql | 9 | condicional/candidato |
| CREATE | COLUMN | observations | VARCHAR(1000); NOT NULL | database/014_return_assessments.sql | 10 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NULL | database/014_return_assessments.sql | 11 | condicional/candidato |
| CREATE | COLUMN | custody | VARCHAR(24); NOT NULL | database/014_return_assessments.sql | 12 | condicional/candidato |
| CREATE | COLUMN | items_json | MEDIUMTEXT; NOT NULL | database/014_return_assessments.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/014_return_assessments.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_assessment_request | (business_id, request_id) | database/014_return_assessments.sql | 15 | condicional/candidato |
| CREATE | KEY | idx_assessment_sale | (business_id, sale_id, id) | database/014_return_assessments.sql | 16 | condicional/candidato |
| CREATE | KEY | idx_assessment_history | (business_id, id) | database/014_return_assessments.sql | 17 | condicional/candidato |
