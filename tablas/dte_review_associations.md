# dte_review_associations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_review_associations | C | backend/private/dte_review_associations.php | 77 |
| dte_review_associations | R | backend/private/dte_review_associations.php | 18 |
| dte_review_associations | R | backend/private/dte_review_associations.php | 70 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_review_associations → businesses (database/075_dte_review_associations.sql:22)
- dte_review_associations → dte_review_folio_checks (database/075_dte_review_associations.sql:23)
- dte_review_associations → users (database/075_dte_review_associations.sql:24)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/075_dte_review_associations.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/075_dte_review_associations.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/075_dte_review_associations.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_kind | ENUM(valores omitidos); NOT NULL | database/075_dte_review_associations.sql | 5 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/075_dte_review_associations.sql | 6 | condicional/candidato |
| CREATE | COLUMN | check_id | BIGINT UNSIGNED; NOT NULL | database/075_dte_review_associations.sql | 7 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/075_dte_review_associations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/075_dte_review_associations.sql | 9 | condicional/candidato |
| CREATE | COLUMN | request_sha256 | CHAR(64); NOT NULL | database/075_dte_review_associations.sql | 10 | condicional/candidato |
| CREATE | COLUMN | attempt_sha256 | CHAR(64); NOT NULL | database/075_dte_review_associations.sql | 11 | condicional/candidato |
| CREATE | COLUMN | prior_status | VARCHAR(32); NOT NULL | database/075_dte_review_associations.sql | 12 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/075_dte_review_associations.sql | 13 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/075_dte_review_associations.sql | 14 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NOT NULL | database/075_dte_review_associations.sql | 15 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/075_dte_review_associations.sql | 16 | condicional/candidato |
| CREATE | COLUMN | evidence | MEDIUMTEXT; NOT NULL | database/075_dte_review_associations.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/075_dte_review_associations.sql | 18 | condicional/candidato |
| CREATE | UNIQUE | uq_review_assoc_attempt | (business_id, attempt_kind, attempt_id) | database/075_dte_review_associations.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_review_assoc_request | (business_id, request_id) | database/075_dte_review_associations.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_review_assoc_folio | (issuer_rut, document_type, folio) | database/075_dte_review_associations.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/075_dte_review_associations.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (check_id) → dte_review_folio_checks(id) | database/075_dte_review_associations.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/075_dte_review_associations.sql | 24 | condicional/candidato |
