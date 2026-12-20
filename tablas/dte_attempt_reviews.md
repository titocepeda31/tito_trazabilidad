# dte_attempt_reviews

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_attempt_reviews | C | backend/private/dte_attempt_reviews.php | 97 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 34 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 49 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 86 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 93 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 94 |
| dte_attempt_reviews | R | backend/private/dte_retry_requests.php | 17 |
| dte_attempt_reviews | R | backend/private/dte_retry_requests.php | 19 |
| dte_attempt_reviews | R | backend/private/dte_review_associations.php | 27 |
| dte_attempt_reviews | R | backend/private/dte_review_folio_checks.php | 15 |
| dte_attempt_reviews | R | backend/private/dte_review_folio_checks.php | 18 |

## Rutas candidatas

- [GET /dte/reviews](../procesos/dte_attempt_reviews-get-dte-reviews-52.md)

## Relaciones históricas de migraciones

- dte_attempt_reviews → businesses (database/073_dte_attempt_reviews.sql:21)
- dte_attempt_reviews → dte_attempt_reviews (database/073_dte_attempt_reviews.sql:22)
- dte_attempt_reviews → users (database/073_dte_attempt_reviews.sql:23)
- dte_retry_requests → dte_attempt_reviews (database/076_dte_retry_requests.sql:20)
- dte_review_folio_checks → dte_attempt_reviews (database/074_dte_review_folio_checks.sql:20)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/073_dte_attempt_reviews.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/073_dte_attempt_reviews.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/073_dte_attempt_reviews.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_kind | ENUM(valores omitidos); NOT NULL | database/073_dte_attempt_reviews.sql | 5 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/073_dte_attempt_reviews.sql | 6 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/073_dte_attempt_reviews.sql | 7 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/073_dte_attempt_reviews.sql | 8 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/073_dte_attempt_reviews.sql | 9 | condicional/candidato |
| CREATE | COLUMN | attempt_sha256 | CHAR(64); NOT NULL | database/073_dte_attempt_reviews.sql | 10 | condicional/candidato |
| CREATE | COLUMN | attempt_status | VARCHAR(32); NOT NULL | database/073_dte_attempt_reviews.sql | 11 | condicional/candidato |
| CREATE | COLUMN | decision | ENUM(valores omitidos); NOT NULL | database/073_dte_attempt_reviews.sql | 12 | condicional/candidato |
| CREATE | COLUMN | ticket | VARCHAR(160); NOT NULL | database/073_dte_attempt_reviews.sql | 13 | condicional/candidato |
| CREATE | COLUMN | evidence | MEDIUMTEXT; NOT NULL | database/073_dte_attempt_reviews.sql | 14 | condicional/candidato |
| CREATE | COLUMN | reported_folio | BIGINT UNSIGNED; NULL | database/073_dte_attempt_reviews.sql | 15 | condicional/candidato |
| CREATE | COLUMN | review_of_id | BIGINT UNSIGNED; NULL | database/073_dte_attempt_reviews.sql | 16 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/073_dte_attempt_reviews.sql | 17 | condicional/candidato |
| CREATE | UNIQUE | uq_attempt_review_approval | (business_id, review_of_id) | database/073_dte_attempt_reviews.sql | 18 | condicional/candidato |
| CREATE | UNIQUE | uq_attempt_review_request | (business_id, request_id) | database/073_dte_attempt_reviews.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_attempt_review | (business_id, attempt_kind, attempt_id, id) | database/073_dte_attempt_reviews.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/073_dte_attempt_reviews.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (review_of_id) → dte_attempt_reviews(id) | database/073_dte_attempt_reviews.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/073_dte_attempt_reviews.sql | 23 | condicional/candidato |
