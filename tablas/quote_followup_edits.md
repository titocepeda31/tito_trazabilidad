# quote_followup_edits

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_followup_edits | C | backend/private/quote_manual_agenda.php | 83 |
| quote_followup_edits | R | backend/private/quote_manual_agenda.php | 75 |

## Rutas candidatas


## Relaciones históricas de migraciones

- quote_followup_edits → quote_followups (database/112_manual_quote_agenda.sql:25)
- quote_followup_edits → users (database/112_manual_quote_agenda.sql:26)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/112_manual_quote_agenda.sql | 14 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/112_manual_quote_agenda.sql | 14 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/112_manual_quote_agenda.sql | 15 | condicional/candidato |
| CREATE | COLUMN | followup_id | BIGINT UNSIGNED; NOT NULL | database/112_manual_quote_agenda.sql | 16 | condicional/candidato |
| CREATE | COLUMN | edited_by | BIGINT UNSIGNED; NOT NULL | database/112_manual_quote_agenda.sql | 17 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/112_manual_quote_agenda.sql | 18 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/112_manual_quote_agenda.sql | 19 | condicional/candidato |
| CREATE | COLUMN | before_data | TEXT; NOT NULL | database/112_manual_quote_agenda.sql | 20 | condicional/candidato |
| CREATE | COLUMN | after_data | TEXT; NOT NULL | database/112_manual_quote_agenda.sql | 21 | condicional/candidato |
| CREATE | COLUMN | edited_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/112_manual_quote_agenda.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_followup_edit_request | (business_id, request_id) | database/112_manual_quote_agenda.sql | 23 | condicional/candidato |
| CREATE | KEY | idx_followup_edit_history | (business_id, followup_id, id) | database/112_manual_quote_agenda.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | fk_followup_edit_followup | (followup_id) → quote_followups(id) | database/112_manual_quote_agenda.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | fk_followup_edit_user | (edited_by) → users(id) | database/112_manual_quote_agenda.sql | 26 | condicional/candidato |
