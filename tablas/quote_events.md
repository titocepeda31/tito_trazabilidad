# quote_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_events | C | backend/private/quotes.php | 52 |
| quote_events | R | backend/private/quotes.php | 66 |
| quote_events | R | backend/private/quotes.php | 175 |
| quote_events | R | backend/private/quotes.php | 176 |
| quote_events | R | backend/private/quotes.php | 298 |
| quote_events | R | backend/private/quotes.php | 681 |

## Rutas candidatas

- [GET /quotes/agenda](../procesos/quotes-get-quotes-agenda-148.md)
- [POST /public/quote/respond](../procesos/quote_mail-post-public-quote-respond-130.md)
- [POST /quotes](../procesos/quotes-post-quotes-324.md)

## Relaciones históricas de migraciones

- quote_events → quotes (database/018_quote_workflow.sql:21)
- quote_events → users (database/018_quote_workflow.sql:22)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/018_quote_workflow.sql | 7 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/018_quote_workflow.sql | 7 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/018_quote_workflow.sql | 8 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/018_quote_workflow.sql | 9 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/018_quote_workflow.sql | 10 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NULL | database/018_quote_workflow.sql | 11 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NULL | database/018_quote_workflow.sql | 12 | condicional/candidato |
| CREATE | COLUMN | event_type | VARCHAR(24); NOT NULL | database/018_quote_workflow.sql | 13 | condicional/candidato |
| CREATE | COLUMN | from_status | VARCHAR(24); NULL | database/018_quote_workflow.sql | 14 | condicional/candidato |
| CREATE | COLUMN | to_status | VARCHAR(24); NOT NULL | database/018_quote_workflow.sql | 15 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(500); NULL | database/018_quote_workflow.sql | 16 | condicional/candidato |
| CREATE | COLUMN | details_json | LONGTEXT; NULL | database/018_quote_workflow.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/018_quote_workflow.sql | 18 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_event_request | (quote_id, request_id) | database/018_quote_workflow.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_quote_events_business | (business_id, quote_id, id) | database/018_quote_workflow.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_events_quote | (quote_id) → quotes(id) | database/018_quote_workflow.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_events_actor | (actor_id) → users(id) | database/018_quote_workflow.sql | 22 | condicional/candidato |
