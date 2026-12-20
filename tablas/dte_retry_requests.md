# dte_retry_requests

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_retry_requests | C | backend/private/dte_retry_requests.php | 53 |
| dte_retry_requests | R | backend/private/dte_attempt_history.php | 36 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 27 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 48 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 52 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 67 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_retry_decisions → dte_retry_requests (database/076_dte_retry_requests.sql:36)
- dte_retry_requests → businesses (database/076_dte_retry_requests.sql:19)
- dte_retry_requests → dte_attempt_reviews (database/076_dte_retry_requests.sql:20)
- dte_retry_requests → users (database/076_dte_retry_requests.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/076_dte_retry_requests.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/076_dte_retry_requests.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/076_dte_retry_requests.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_kind | ENUM(valores omitidos); NOT NULL | database/076_dte_retry_requests.sql | 5 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/076_dte_retry_requests.sql | 6 | condicional/candidato |
| CREATE | COLUMN | review_id | BIGINT UNSIGNED; NOT NULL | database/076_dte_retry_requests.sql | 7 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/076_dte_retry_requests.sql | 8 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/076_dte_retry_requests.sql | 9 | condicional/candidato |
| CREATE | COLUMN | request_sha256 | CHAR(64); NOT NULL | database/076_dte_retry_requests.sql | 10 | condicional/candidato |
| CREATE | COLUMN | attempt_sha256 | CHAR(64); NOT NULL | database/076_dte_retry_requests.sql | 11 | condicional/candidato |
| CREATE | COLUMN | prior_status | VARCHAR(32); NOT NULL | database/076_dte_retry_requests.sql | 12 | condicional/candidato |
| CREATE | COLUMN | ticket | VARCHAR(160); NOT NULL | database/076_dte_retry_requests.sql | 13 | condicional/candidato |
| CREATE | COLUMN | evidence | MEDIUMTEXT; NOT NULL | database/076_dte_retry_requests.sql | 14 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/076_dte_retry_requests.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_retry_request | (business_id, request_id) | database/076_dte_retry_requests.sql | 16 | condicional/candidato |
| CREATE | UNIQUE | uq_retry_review | (business_id, review_id) | database/076_dte_retry_requests.sql | 17 | condicional/candidato |
| CREATE | KEY | idx_retry_attempt | (business_id, attempt_kind, attempt_id, id) | database/076_dte_retry_requests.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/076_dte_retry_requests.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (review_id) → dte_attempt_reviews(id) | database/076_dte_retry_requests.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/076_dte_retry_requests.sql | 21 | condicional/candidato |
