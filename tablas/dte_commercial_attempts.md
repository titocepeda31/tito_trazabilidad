# dte_commercial_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_commercial_attempts | C | backend/private/dte_commercial_emission.php | 94 |
| dte_commercial_attempts | R | backend/private/dte_commercial_emission.php | 18 |
| dte_commercial_attempts | R | backend/private/dte_commercial_mail.php | 20 |
| dte_commercial_attempts | R | backend/private/dte_commercial_reconciliation.php | 71 |
| dte_commercial_attempts | R | backend/private/dte_commercial_reconciliation.php | 84 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 57 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 67 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 73 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 81 |
| dte_commercial_attempts | R | backend/private/dte_registry.php | 103 |
| dte_commercial_attempts | U | backend/private/dte_commercial_emission.php | 99 |
| dte_commercial_attempts | U | backend/private/dte_commercial_recovery.php | 85 |

## Rutas candidatas

- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)

## Relaciones históricas de migraciones

- dte_commercial_attempts → businesses (database/061_dte_commercial_attempts.sql:32)
- dte_commercial_attempts → dte_documents (database/061_dte_commercial_attempts.sql:34)
- dte_commercial_attempts → dte_tax_reviews (database/061_dte_commercial_attempts.sql:35)
- dte_commercial_attempts → sales (database/061_dte_commercial_attempts.sql:33)
- dte_commercial_attempts → users (database/061_dte_commercial_attempts.sql:36)
- dte_commercial_queries → dte_commercial_attempts (database/063_dte_commercial_queries.sql:15)
- dte_commercial_reconciliations → dte_commercial_attempts (database/062_dte_commercial_reconciliations.sql:18)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/061_dte_commercial_attempts.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/061_dte_commercial_attempts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/061_dte_commercial_attempts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/061_dte_commercial_attempts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | draft_id | BIGINT UNSIGNED; NOT NULL | database/061_dte_commercial_attempts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | review_id | BIGINT UNSIGNED; NOT NULL | database/061_dte_commercial_attempts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/061_dte_commercial_attempts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/061_dte_commercial_attempts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | idempotency_key | CHAR(36); NOT NULL | database/061_dte_commercial_attempts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | payload_sha256 | CHAR(64); NOT NULL | database/061_dte_commercial_attempts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | payload_json | MEDIUMTEXT; NOT NULL | database/061_dte_commercial_attempts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/061_dte_commercial_attempts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | recipient_rut | VARCHAR(16); NOT NULL | database/061_dte_commercial_attempts.sql | 15 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/061_dte_commercial_attempts.sql | 16 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/061_dte_commercial_attempts.sql | 17 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/061_dte_commercial_attempts.sql | 18 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/061_dte_commercial_attempts.sql | 19 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/061_dte_commercial_attempts.sql | 20 | condicional/candidato |
| CREATE | COLUMN | provider_token | VARCHAR(250); NULL | database/061_dte_commercial_attempts.sql | 21 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NULL | database/061_dte_commercial_attempts.sql | 22 | condicional/candidato |
| CREATE | COLUMN | provider_code | VARCHAR(30); NULL | database/061_dte_commercial_attempts.sql | 23 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/061_dte_commercial_attempts.sql | 24 | condicional/candidato |
| CREATE | COLUMN | finished_at | DATETIME; NULL | database/061_dte_commercial_attempts.sql | 25 | condicional/candidato |
| CREATE | UNIQUE | uq_commercial_sale | (business_id, sale_id) | database/061_dte_commercial_attempts.sql | 26 | condicional/candidato |
| CREATE | UNIQUE | uq_commercial_draft | (business_id, draft_id) | database/061_dte_commercial_attempts.sql | 27 | condicional/candidato |
| CREATE | UNIQUE | uq_commercial_request | (business_id, request_id) | database/061_dte_commercial_attempts.sql | 28 | condicional/candidato |
| CREATE | UNIQUE | uq_commercial_idempotency | (idempotency_key) | database/061_dte_commercial_attempts.sql | 29 | condicional/candidato |
| CREATE | UNIQUE | uq_commercial_folio | (issuer_rut, document_type, folio) | database/061_dte_commercial_attempts.sql | 30 | condicional/candidato |
| CREATE | KEY | idx_commercial_history | (business_id, id) | database/061_dte_commercial_attempts.sql | 31 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/061_dte_commercial_attempts.sql | 32 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/061_dte_commercial_attempts.sql | 33 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (draft_id) → dte_documents(id) | database/061_dte_commercial_attempts.sql | 34 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (review_id) → dte_tax_reviews(id) | database/061_dte_commercial_attempts.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/061_dte_commercial_attempts.sql | 36 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/061_dte_commercial_attempts.sql | 37 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/061_dte_commercial_attempts.sql | 38 | condicional/candidato |
| ADD | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/077_dte_attempt_history.sql | 4 | condicional/candidato |
| ADD | COLUMN | previous_attempt_id | BIGINT UNSIGNED; NULL | database/077_dte_attempt_history.sql | 5 | condicional/candidato |
| ADD | COLUMN | retry_id | BIGINT UNSIGNED; NULL | database/077_dte_attempt_history.sql | 6 | condicional/candidato |
| ADD | UNIQUE | if |  | database/077_dte_attempt_history.sql | 7 | declarado |
| ADD | UNIQUE | if |  | database/077_dte_attempt_history.sql | 8 | declarado |
| ADD | UNIQUE | if |  | database/077_dte_attempt_history.sql | 9 | declarado |
| ADD | UNIQUE | if |  | database/077_dte_attempt_history.sql | 10 | declarado |
| DROP | INDEX | if |  | database/077_dte_attempt_history.sql | 12 | condicional/candidato |
| DROP | INDEX | if |  | database/077_dte_attempt_history.sql | 13 | condicional/candidato |
