# dte_credit_note_discards

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_credit_note_discards | C | backend/private/dte_nc_discards.php | 45 |
| dte_credit_note_discards | R | backend/private/dte_credit_notes.php | 72 |
| dte_credit_note_discards | R | backend/private/dte_nc_discards.php | 36 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_credit_note_discards → businesses (database/056_dte_credit_note_discards.sql:27)
- dte_credit_note_discards → dte_credit_note_drafts (database/056_dte_credit_note_discards.sql:26)
- dte_credit_note_discards → dte_original_documents (database/056_dte_credit_note_discards.sql:28)
- dte_credit_note_discards → users (database/056_dte_credit_note_discards.sql:29)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | draft_id | BIGINT UNSIGNED; NOT NULL | database/056_dte_credit_note_discards.sql | 14 | condicional/candidato |
| CREATE | PRIMARY | primary | (draft_id) | database/056_dte_credit_note_discards.sql | 14 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/056_dte_credit_note_discards.sql | 15 | condicional/candidato |
| CREATE | COLUMN | original_id | BIGINT UNSIGNED; NOT NULL | database/056_dte_credit_note_discards.sql | 16 | condicional/candidato |
| CREATE | COLUMN | draft_sha256 | CHAR(64); NOT NULL | database/056_dte_credit_note_discards.sql | 17 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(500); NOT NULL | database/056_dte_credit_note_discards.sql | 18 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/056_dte_credit_note_discards.sql | 19 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/056_dte_credit_note_discards.sql | 20 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/056_dte_credit_note_discards.sql | 21 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/056_dte_credit_note_discards.sql | 22 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/056_dte_credit_note_discards.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_nc_discard_request | (business_id, request_id) | database/056_dte_credit_note_discards.sql | 24 | condicional/candidato |
| CREATE | KEY | idx_nc_discard_original | (business_id, original_id) | database/056_dte_credit_note_discards.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (draft_id) → dte_credit_note_drafts(id) | database/056_dte_credit_note_discards.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/056_dte_credit_note_discards.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (original_id) → dte_original_documents(id) | database/056_dte_credit_note_discards.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/056_dte_credit_note_discards.sql | 29 | condicional/candidato |
