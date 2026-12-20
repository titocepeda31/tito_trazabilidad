# dte_review_folio_checks

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_review_folio_checks | C | backend/private/dte_review_folio_checks.php | 66 |
| dte_review_folio_checks | R | backend/private/dte_retry_requests.php | 19 |
| dte_review_folio_checks | R | backend/private/dte_review_associations.php | 25 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 35 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 43 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 52 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 63 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_review_associations → dte_review_folio_checks (database/075_dte_review_associations.sql:23)
- dte_review_folio_checks → businesses (database/074_dte_review_folio_checks.sql:19)
- dte_review_folio_checks → dte_attempt_reviews (database/074_dte_review_folio_checks.sql:20)
- dte_review_folio_checks → users (database/074_dte_review_folio_checks.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/074_dte_review_folio_checks.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/074_dte_review_folio_checks.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/074_dte_review_folio_checks.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_kind | ENUM(valores omitidos); NOT NULL | database/074_dte_review_folio_checks.sql | 5 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/074_dte_review_folio_checks.sql | 6 | condicional/candidato |
| CREATE | COLUMN | review_id | BIGINT UNSIGNED; NOT NULL | database/074_dte_review_folio_checks.sql | 7 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/074_dte_review_folio_checks.sql | 8 | condicional/candidato |
| CREATE | COLUMN | attempt_sha256 | CHAR(64); NOT NULL | database/074_dte_review_folio_checks.sql | 9 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/074_dte_review_folio_checks.sql | 10 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/074_dte_review_folio_checks.sql | 11 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NOT NULL | database/074_dte_review_folio_checks.sql | 12 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/074_dte_review_folio_checks.sql | 13 | condicional/candidato |
| CREATE | COLUMN | xml_bytes | MEDIUMBLOB; NOT NULL | database/074_dte_review_folio_checks.sql | 14 | condicional/candidato |
| CREATE | COLUMN | byte_size | INT UNSIGNED; NOT NULL | database/074_dte_review_folio_checks.sql | 15 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/074_dte_review_folio_checks.sql | 16 | condicional/candidato |
| CREATE | UNIQUE | uq_folio_check_review | (business_id, review_id) | database/074_dte_review_folio_checks.sql | 17 | condicional/candidato |
| CREATE | KEY | idx_folio_check_attempt | (business_id, attempt_kind, attempt_id, id) | database/074_dte_review_folio_checks.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/074_dte_review_folio_checks.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (review_id) → dte_attempt_reviews(id) | database/074_dte_review_folio_checks.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/074_dte_review_folio_checks.sql | 21 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/074_dte_review_folio_checks.sql | 22 | condicional/candidato |
