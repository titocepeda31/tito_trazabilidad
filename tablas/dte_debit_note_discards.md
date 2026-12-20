# dte_debit_note_discards

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_debit_note_discards | C | backend/private/dte_debit_notes.php | 107 |
| dte_debit_note_discards | R | backend/private/dte_debit_notes.php | 51 |
| dte_debit_note_discards | R | backend/private/dte_debit_notes.php | 104 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_debit_note_discards → businesses (database/057_dte_debit_note_drafts.sql:37)
- dte_debit_note_discards → dte_debit_note_drafts (database/057_dte_debit_note_drafts.sql:36)
- dte_debit_note_discards → users (database/057_dte_debit_note_drafts.sql:38)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | draft_id | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 26 | condicional/candidato |
| CREATE | PRIMARY | primary | (draft_id) | database/057_dte_debit_note_drafts.sql | 26 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 27 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 28 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(500); NOT NULL | database/057_dte_debit_note_drafts.sql | 29 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/057_dte_debit_note_drafts.sql | 30 | condicional/candidato |
| CREATE | COLUMN | draft_sha256 | CHAR(64); NOT NULL | database/057_dte_debit_note_drafts.sql | 31 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/057_dte_debit_note_drafts.sql | 32 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/057_dte_debit_note_drafts.sql | 33 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/057_dte_debit_note_drafts.sql | 34 | condicional/candidato |
| CREATE | UNIQUE | uq_nd_discard_request | (business_id, request_id) | database/057_dte_debit_note_drafts.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (draft_id) → dte_debit_note_drafts(id) | database/057_dte_debit_note_drafts.sql | 36 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/057_dte_debit_note_drafts.sql | 37 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/057_dte_debit_note_drafts.sql | 38 | condicional/candidato |
