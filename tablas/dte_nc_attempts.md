# dte_nc_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nc_attempts | C | backend/private/dte_nc_emission.php | 94 |
| dte_nc_attempts | R | backend/private/dte_commercial_mail.php | 24 |
| dte_nc_attempts | R | backend/private/dte_nc_emission.php | 13 |
| dte_nc_attempts | R | backend/private/dte_nc_reconciliation.php | 17 |
| dte_nc_attempts | R | backend/private/dte_nc_reconciliation.php | 32 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 26 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 36 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 42 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 50 |
| dte_nc_attempts | R | backend/private/sales_history.php | 31 |
| dte_nc_attempts | U | backend/private/dte_nc_emission.php | 98 |
| dte_nc_attempts | U | backend/private/dte_nc_recovery.php | 54 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nc_attempts → businesses (database/064_dte_nc_attempts.sql:27)
- dte_nc_attempts → dte_credit_note_drafts (database/064_dte_nc_attempts.sql:29)
- dte_nc_attempts → dte_original_documents (database/064_dte_nc_attempts.sql:28)
- dte_nc_attempts → dte_original_verifications (database/064_dte_nc_attempts.sql:30)
- dte_nc_attempts → users (database/064_dte_nc_attempts.sql:31)
- dte_nc_queries → dte_nc_attempts (database/066_dte_nc_queries.sql:14)
- dte_nc_reconciliations → dte_nc_attempts (database/065_dte_nc_reconciliations.sql:18)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/064_dte_nc_attempts.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/064_dte_nc_attempts.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/064_dte_nc_attempts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | original_id | BIGINT UNSIGNED; NOT NULL | database/064_dte_nc_attempts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | draft_id | BIGINT UNSIGNED; NOT NULL | database/064_dte_nc_attempts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | verification_id | BIGINT UNSIGNED; NOT NULL | database/064_dte_nc_attempts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/064_dte_nc_attempts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/064_dte_nc_attempts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | idempotency_key | CHAR(36); NOT NULL | database/064_dte_nc_attempts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | payload_sha256 | CHAR(64); NOT NULL | database/064_dte_nc_attempts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | payload_json | MEDIUMTEXT; NOT NULL | database/064_dte_nc_attempts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/064_dte_nc_attempts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/064_dte_nc_attempts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/064_dte_nc_attempts.sql | 15 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NULL | database/064_dte_nc_attempts.sql | 16 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/064_dte_nc_attempts.sql | 17 | condicional/candidato |
| CREATE | COLUMN | provider_token | VARCHAR(250); NULL | database/064_dte_nc_attempts.sql | 18 | condicional/candidato |
| CREATE | COLUMN | provider_code | VARCHAR(30); NULL | database/064_dte_nc_attempts.sql | 19 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/064_dte_nc_attempts.sql | 20 | condicional/candidato |
| CREATE | COLUMN | finished_at | DATETIME; NULL | database/064_dte_nc_attempts.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_attempt_draft | (business_id, draft_id) | database/064_dte_nc_attempts.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_attempt_request | (business_id, request_id) | database/064_dte_nc_attempts.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_attempt_idem | (idempotency_key) | database/064_dte_nc_attempts.sql | 24 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_attempt_folio | (issuer_rut, folio) | database/064_dte_nc_attempts.sql | 25 | condicional/candidato |
| CREATE | KEY | idx_nc_attempt_original | (business_id, original_id, id) | database/064_dte_nc_attempts.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/064_dte_nc_attempts.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (original_id) → dte_original_documents(id) | database/064_dte_nc_attempts.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (draft_id) → dte_credit_note_drafts(id) | database/064_dte_nc_attempts.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (verification_id) → dte_original_verifications(id) | database/064_dte_nc_attempts.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/064_dte_nc_attempts.sql | 31 | condicional/candidato |
| ADD | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/077_dte_attempt_history.sql | 15 | condicional/candidato |
| ADD | COLUMN | previous_attempt_id | BIGINT UNSIGNED; NULL | database/077_dte_attempt_history.sql | 16 | condicional/candidato |
| ADD | COLUMN | retry_id | BIGINT UNSIGNED; NULL | database/077_dte_attempt_history.sql | 17 | condicional/candidato |
| ADD | UNIQUE | if |  | database/077_dte_attempt_history.sql | 18 | declarado |
| ADD | UNIQUE | if |  | database/077_dte_attempt_history.sql | 19 | declarado |
| ADD | UNIQUE | if |  | database/077_dte_attempt_history.sql | 20 | declarado |
| DROP | INDEX | if |  | database/077_dte_attempt_history.sql | 22 | condicional/candidato |
