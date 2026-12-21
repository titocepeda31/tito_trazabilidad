# dte_original_verifications

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_original_verifications | C | backend/private/dte_original_verifications.php | 57 |
| dte_original_verifications | R | backend/private/dte_nc_reconciliation.php | 44 |
| dte_original_verifications | R | backend/private/dte_nd_reconciliation.php | 44 |
| dte_original_verifications | R | backend/private/dte_original_verifications.php | 13 |
| dte_original_verifications | R | backend/private/dte_original_verifications.php | 32 |
| dte_original_verifications | R | backend/private/dte_original_verifications.php | 51 |

## Rutas candidatas

- [GET /dte/originals](../procesos/dte_originals-get-dte-originals-110.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)

## Relaciones históricas de migraciones

- dte_debit_note_drafts → dte_original_verifications (database/057_dte_debit_note_drafts.sql:20)
- dte_external_credit_notes → dte_original_verifications (database/055_dte_external_credit_notes.sql:30)
- dte_nc_attempts → dte_original_verifications (database/064_dte_nc_attempts.sql:30)
- dte_nd_attempts → dte_original_verifications (database/067_dte_nd_attempts.sql:30)
- dte_original_verifications → businesses (database/054_dte_original_verifications.sql:20)
- dte_original_verifications → dte_original_documents (database/054_dte_original_verifications.sql:21)
- dte_original_verifications → dte_original_verifications (database/054_dte_original_verifications.sql:22)
- dte_original_verifications → users (database/054_dte_original_verifications.sql:23)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/054_dte_original_verifications.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/054_dte_original_verifications.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/054_dte_original_verifications.sql | 4 | condicional/candidato |
| CREATE | COLUMN | original_id | BIGINT UNSIGNED; NOT NULL | database/054_dte_original_verifications.sql | 5 | condicional/candidato |
| CREATE | COLUMN | original_sha256 | CHAR(64); NOT NULL | database/054_dte_original_verifications.sql | 6 | condicional/candidato |
| CREATE | COLUMN | previous_id | BIGINT UNSIGNED; NULL | database/054_dte_original_verifications.sql | 7 | condicional/candidato |
| CREATE | COLUMN | local_status | ENUM(valores omitidos); NOT NULL | database/054_dte_original_verifications.sql | 8 | condicional/candidato |
| CREATE | COLUMN | reported_status | ENUM(valores omitidos); NOT NULL | database/054_dte_original_verifications.sql | 9 | condicional/candidato |
| CREATE | COLUMN | reported_source | ENUM(valores omitidos); NOT NULL | database/054_dte_original_verifications.sql | 10 | condicional/candidato |
| CREATE | COLUMN | checked_on | DATE; NOT NULL | database/054_dte_original_verifications.sql | 11 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/054_dte_original_verifications.sql | 12 | condicional/candidato |
| CREATE | COLUMN | notes | VARCHAR(500); NOT NULL | database/054_dte_original_verifications.sql | 13 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/054_dte_original_verifications.sql | 14 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/054_dte_original_verifications.sql | 15 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/054_dte_original_verifications.sql | 16 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/054_dte_original_verifications.sql | 17 | condicional/candidato |
| CREATE | UNIQUE | uq_dte_verification_request | (business_id, request_id) | database/054_dte_original_verifications.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_dte_verification_original | (business_id, original_id, id) | database/054_dte_original_verifications.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/054_dte_original_verifications.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (original_id) → dte_original_documents(id) | database/054_dte_original_verifications.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (previous_id) → dte_original_verifications(id) | database/054_dte_original_verifications.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/054_dte_original_verifications.sql | 23 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/054_dte_original_verifications.sql | 24 | condicional/candidato |
