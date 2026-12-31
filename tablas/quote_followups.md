# quote_followups

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_followups | C | backend/private/quote_manual_agenda.php | 61 |
| quote_followups | C | backend/private/quotes.php | 246 |
| quote_followups | R | backend/private/dashboard_operations.php | 27 |
| quote_followups | R | backend/private/habitual_credit.php | 160 |
| quote_followups | R | backend/private/management_dashboard.php | 113 |
| quote_followups | R | backend/private/quote_manual_agenda.php | 56 |
| quote_followups | R | backend/private/quote_manual_agenda.php | 77 |
| quote_followups | R | backend/private/quote_manual_agenda.php | 97 |
| quote_followups | R | backend/private/quote_manual_agenda.php | 99 |
| quote_followups | R | backend/private/quotes.php | 178 |
| quote_followups | R | backend/private/quotes.php | 179 |
| quote_followups | R | backend/private/quotes.php | 180 |
| quote_followups | R | backend/private/quotes.php | 181 |
| quote_followups | R | backend/private/quotes.php | 197 |
| quote_followups | R | backend/private/quotes.php | 223 |
| quote_followups | R | backend/private/quotes.php | 241 |
| quote_followups | R | backend/private/quotes.php | 261 |
| quote_followups | U | backend/private/quote_manual_agenda.php | 81 |
| quote_followups | U | backend/private/quote_manual_agenda.php | 101 |
| quote_followups | U | backend/private/quotes.php | 263 |

## Rutas candidatas

- [GET /quotes/agenda](../procesos/quotes-get-quotes-agenda-148.md)
- [GET /quotes/agenda-alerts](../procesos/quotes-get-quotes-agenda-alerts-195.md)
- [GET /quotes/followups](../procesos/quotes-get-quotes-followups-202.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-91.md)
- [POST /quotes/followups](../procesos/quote_manual_agenda-post-quotes-followups-45.md)

## Relaciones históricas de migraciones

- quote_followup_edits → quote_followups (database/112_manual_quote_agenda.sql:25)
- quote_followups → habitual_clients (database/023_quote_followups.sql:28)
- quote_followups → quotes (database/023_quote_followups.sql:27)
- quote_followups → users (database/023_quote_followups.sql:29)
- quote_followups → users (database/023_quote_followups.sql:30)
- quote_followups → users (database/023_quote_followups.sql:31)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/023_quote_followups.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/023_quote_followups.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/023_quote_followups.sql | 4 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/023_quote_followups.sql | 5 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/023_quote_followups.sql | 6 | condicional/candidato |
| CREATE | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/023_quote_followups.sql | 7 | condicional/candidato |
| CREATE | COLUMN | channel | ENUM(valores omitidos); NOT NULL | database/023_quote_followups.sql | 8 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(1000); NOT NULL | database/023_quote_followups.sql | 9 | condicional/candidato |
| CREATE | COLUMN | due_on | DATE; NULL | database/023_quote_followups.sql | 10 | condicional/candidato |
| CREATE | COLUMN | assigned_to | BIGINT UNSIGNED; NOT NULL | database/023_quote_followups.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/023_quote_followups.sql | 12 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/023_quote_followups.sql | 13 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/023_quote_followups.sql | 14 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL | database/023_quote_followups.sql | 15 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/023_quote_followups.sql | 16 | condicional/candidato |
| CREATE | COLUMN | closed_by | BIGINT UNSIGNED; NULL | database/023_quote_followups.sql | 17 | condicional/candidato |
| CREATE | COLUMN | closed_at | DATETIME; NULL | database/023_quote_followups.sql | 18 | condicional/candidato |
| CREATE | COLUMN | close_note | VARCHAR(500); NULL | database/023_quote_followups.sql | 19 | condicional/candidato |
| CREATE | COLUMN | close_request_id | CHAR(36); NULL | database/023_quote_followups.sql | 20 | condicional/candidato |
| CREATE | COLUMN | close_payload_hash | CHAR(64); NULL | database/023_quote_followups.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_followup_request | (business_id, request_id) | database/023_quote_followups.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_followup_close | (business_id, close_request_id) | database/023_quote_followups.sql | 23 | condicional/candidato |
| CREATE | KEY | idx_followup_quote | (business_id, quote_id, id) | database/023_quote_followups.sql | 24 | condicional/candidato |
| CREATE | KEY | idx_followup_client | (business_id, client_id, id) | database/023_quote_followups.sql | 25 | condicional/candidato |
| CREATE | KEY | idx_followup_due | (business_id, status, due_on, id) | database/023_quote_followups.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_followup_quote | (quote_id) → quotes(id) | database/023_quote_followups.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | fk_followup_client | (client_id) → habitual_clients(id) | database/023_quote_followups.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | fk_followup_assignee | (assigned_to) → users(id) | database/023_quote_followups.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | fk_followup_creator | (created_by) → users(id) | database/023_quote_followups.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | fk_followup_closer | (closed_by) → users(id) | database/023_quote_followups.sql | 31 | condicional/candidato |
| MODIFY | COLUMN | quote_id | BIGINT UNSIGNED; NULL | database/112_manual_quote_agenda.sql | 4 | declarado |
| ADD | COLUMN | due_time | TIME; NULL | database/112_manual_quote_agenda.sql | 5 | condicional/candidato |
| ADD | COLUMN | revision | INT UNSIGNED; NOT NULL; DEFAULT declarado | database/112_manual_quote_agenda.sql | 9 | condicional/candidato |
