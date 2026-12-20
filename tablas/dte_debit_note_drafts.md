# dte_debit_note_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_debit_note_drafts | C | backend/private/dte_debit_notes.php | 94 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 13 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 51 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 92 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 105 |
| dte_debit_note_drafts | R | backend/private/dte_nd_emission.php | 37 |
| dte_debit_note_drafts | R | backend/private/dte_nd_emission.php | 58 |
| dte_debit_note_drafts | R | backend/private/dte_nd_emission.php | 71 |
| dte_debit_note_drafts | R | backend/private/dte_nd_reconciliation.php | 40 |
| dte_debit_note_drafts | U | backend/private/dte_debit_notes.php | 108 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_debit_note_discards → dte_debit_note_drafts (database/057_dte_debit_note_drafts.sql:36)
- dte_debit_note_drafts → businesses (database/057_dte_debit_note_drafts.sql:18)
- dte_debit_note_drafts → dte_original_documents (database/057_dte_debit_note_drafts.sql:19)
- dte_debit_note_drafts → dte_original_verifications (database/057_dte_debit_note_drafts.sql:20)
- dte_debit_note_drafts → users (database/057_dte_debit_note_drafts.sql:21)
- dte_nd_attempts → dte_debit_note_drafts (database/067_dte_nd_attempts.sql:29)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/057_dte_debit_note_drafts.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/057_dte_debit_note_drafts.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | original_id | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | verification_id | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/057_dte_debit_note_drafts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | MEDIUMTEXT; NOT NULL | database/057_dte_debit_note_drafts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | snapshot_sha256 | CHAR(64); NOT NULL | database/057_dte_debit_note_drafts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/057_dte_debit_note_drafts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/057_dte_debit_note_drafts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/057_dte_debit_note_drafts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/057_dte_debit_note_drafts.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_nd_active | (business_id, original_id, active_slot) | database/057_dte_debit_note_drafts.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_nd_request | (business_id, request_id) | database/057_dte_debit_note_drafts.sql | 16 | condicional/candidato |
| CREATE | KEY | idx_nd_original | (business_id, original_id, id) | database/057_dte_debit_note_drafts.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/057_dte_debit_note_drafts.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (original_id) → dte_original_documents(id) | database/057_dte_debit_note_drafts.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (verification_id) → dte_original_verifications(id) | database/057_dte_debit_note_drafts.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/057_dte_debit_note_drafts.sql | 21 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/057_dte_debit_note_drafts.sql | 22 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/057_dte_debit_note_drafts.sql | 23 | condicional/candidato |
