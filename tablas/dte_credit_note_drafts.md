# dte_credit_note_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_credit_note_drafts | C | backend/private/dte_credit_notes.php | 102 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 18 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 20 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 73 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 100 |
| dte_credit_note_drafts | R | backend/private/dte_external_credit_notes.php | 56 |
| dte_credit_note_drafts | R | backend/private/dte_nc_discards.php | 40 |
| dte_credit_note_drafts | R | backend/private/dte_nc_emission.php | 53 |
| dte_credit_note_drafts | R | backend/private/dte_nc_emission.php | 71 |
| dte_credit_note_drafts | R | backend/private/dte_nc_emission.php | 84 |
| dte_credit_note_drafts | R | backend/private/dte_nc_reconciliation.php | 40 |
| dte_credit_note_drafts | U | backend/private/dte_nc_discards.php | 46 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_credit_note_discards → dte_credit_note_drafts (database/056_dte_credit_note_discards.sql:26)
- dte_credit_note_drafts → businesses (database/053_dte_credit_note_drafts.sql:19)
- dte_credit_note_drafts → dte_original_documents (database/053_dte_credit_note_drafts.sql:20)
- dte_credit_note_drafts → users (database/053_dte_credit_note_drafts.sql:21)
- dte_external_credit_notes → dte_credit_note_drafts (database/055_dte_external_credit_notes.sql:29)
- dte_nc_attempts → dte_credit_note_drafts (database/064_dte_nc_attempts.sql:29)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/053_dte_credit_note_drafts.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/053_dte_credit_note_drafts.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/053_dte_credit_note_drafts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | original_id | BIGINT UNSIGNED; NOT NULL | database/053_dte_credit_note_drafts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | source_kind | ENUM(valores omitidos); NOT NULL | database/053_dte_credit_note_drafts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | source_id | BIGINT UNSIGNED; NOT NULL | database/053_dte_credit_note_drafts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | reference_code | TINYINT UNSIGNED; NOT NULL | database/053_dte_credit_note_drafts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/053_dte_credit_note_drafts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/053_dte_credit_note_drafts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | snapshot_sha256 | CHAR(64); NOT NULL | database/053_dte_credit_note_drafts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/053_dte_credit_note_drafts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/053_dte_credit_note_drafts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/053_dte_credit_note_drafts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/053_dte_credit_note_drafts.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_source | (business_id, source_kind, source_id) | database/053_dte_credit_note_drafts.sql | 16 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_request | (business_id, request_id) | database/053_dte_credit_note_drafts.sql | 17 | condicional/candidato |
| CREATE | KEY | idx_nc_original | (business_id, original_id, id) | database/053_dte_credit_note_drafts.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/053_dte_credit_note_drafts.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (original_id) → dte_original_documents(id) | database/053_dte_credit_note_drafts.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/053_dte_credit_note_drafts.sql | 21 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/053_dte_credit_note_drafts.sql | 22 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/053_dte_credit_note_drafts.sql | 23 | condicional/candidato |
| ADD | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/056_dte_credit_note_discards.sql | 7 | condicional/candidato |
| ADD | UNIQUE | uq_nc_active_source | (business_id, source_kind, source_id, active_slot) | database/056_dte_credit_note_discards.sql | 7 | condicional/candidato |
| DROP | INDEX | uq_nc_source |  | database/056_dte_credit_note_discards.sql | 7 | condicional/candidato |
| ADD | CHECK | sin nombre | expresión omitida; consultar migración | database/056_dte_credit_note_discards.sql | 7 | condicional/candidato |
