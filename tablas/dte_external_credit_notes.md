# dte_external_credit_notes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_external_credit_notes | C | backend/private/dte_external_credit_notes.php | 66 |
| dte_external_credit_notes | C | backend/private/dte_nc_reconciliation.php | 55 |
| dte_external_credit_notes | R | backend/private/dte_external_credit_notes.php | 53 |
| dte_external_credit_notes | R | backend/private/dte_external_credit_notes.php | 63 |
| dte_external_credit_notes | R | backend/private/dte_nc_discards.php | 43 |
| dte_external_credit_notes | R | backend/private/dte_nc_emission.php | 56 |
| dte_external_credit_notes | R | backend/private/dte_nc_reconciliation.php | 49 |
| dte_external_credit_notes | R | backend/private/dte_nc_recovery.php | 51 |
| dte_external_credit_notes | R | backend/private/dte_review_folio_checks.php | 34 |
| dte_external_credit_notes | R | backend/private/sales_history.php | 31 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_external_credit_notes → businesses (database/055_dte_external_credit_notes.sql:27)
- dte_external_credit_notes → dte_credit_note_drafts (database/055_dte_external_credit_notes.sql:29)
- dte_external_credit_notes → dte_original_documents (database/055_dte_external_credit_notes.sql:28)
- dte_external_credit_notes → dte_original_verifications (database/055_dte_external_credit_notes.sql:30)
- dte_external_credit_notes → users (database/055_dte_external_credit_notes.sql:31)
- dte_nc_reconciliations → dte_external_credit_notes (database/065_dte_nc_reconciliations.sql:19)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/055_dte_external_credit_notes.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/055_dte_external_credit_notes.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 5 | condicional/candidato |
| CREATE | COLUMN | original_id | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 6 | condicional/candidato |
| CREATE | COLUMN | draft_id | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 7 | condicional/candidato |
| CREATE | COLUMN | verification_id | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 8 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/055_dte_external_credit_notes.sql | 9 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 10 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/055_dte_external_credit_notes.sql | 11 | condicional/candidato |
| CREATE | COLUMN | net_clp | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 12 | condicional/candidato |
| CREATE | COLUMN | exempt_clp | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 13 | condicional/candidato |
| CREATE | COLUMN | vat_clp | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 14 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 15 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/055_dte_external_credit_notes.sql | 16 | condicional/candidato |
| CREATE | COLUMN | snapshot_sha256 | CHAR(64); NOT NULL | database/055_dte_external_credit_notes.sql | 17 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/055_dte_external_credit_notes.sql | 18 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/055_dte_external_credit_notes.sql | 19 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/055_dte_external_credit_notes.sql | 20 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/055_dte_external_credit_notes.sql | 21 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/055_dte_external_credit_notes.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_external_nc_draft | (business_id, draft_id) | database/055_dte_external_credit_notes.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_external_nc_folio | (issuer_rut, folio) | database/055_dte_external_credit_notes.sql | 24 | condicional/candidato |
| CREATE | UNIQUE | uq_external_nc_request | (business_id, request_id) | database/055_dte_external_credit_notes.sql | 25 | condicional/candidato |
| CREATE | KEY | idx_external_nc_original | (business_id, original_id, id) | database/055_dte_external_credit_notes.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/055_dte_external_credit_notes.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (original_id) → dte_original_documents(id) | database/055_dte_external_credit_notes.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (draft_id) → dte_credit_note_drafts(id) | database/055_dte_external_credit_notes.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (verification_id) → dte_original_verifications(id) | database/055_dte_external_credit_notes.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/055_dte_external_credit_notes.sql | 31 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/055_dte_external_credit_notes.sql | 32 | condicional/candidato |
| ADD | COLUMN | source | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/065_dte_nc_reconciliations.sql | 4 | condicional/candidato |
