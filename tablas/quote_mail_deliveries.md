# quote_mail_deliveries

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_mail_deliveries | C | backend/private/quote_mail.php | 102 |
| quote_mail_deliveries | R | backend/private/quote_mail.php | 30 |
| quote_mail_deliveries | R | backend/private/quote_mail.php | 81 |
| quote_mail_deliveries | U | backend/private/quote_mail.php | 116 |
| quote_mail_deliveries | U | backend/private/quote_mail.php | 141 |

## Rutas candidatas

- [POST /public/quote/preview](../procesos/quote_mail-post-public-quote-preview-122.md)
- [POST /public/quote/respond](../procesos/quote_mail-post-public-quote-respond-130.md)

## Relaciones históricas de migraciones

- quote_mail_deliveries → businesses (database/106_quote_mail_response.sql:24)
- quote_mail_deliveries → quotes (database/106_quote_mail_response.sql:25)
- quote_mail_deliveries → users (database/106_quote_mail_response.sql:26)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/106_quote_mail_response.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/106_quote_mail_response.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/106_quote_mail_response.sql | 4 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/106_quote_mail_response.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/106_quote_mail_response.sql | 6 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/106_quote_mail_response.sql | 7 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/106_quote_mail_response.sql | 8 | condicional/candidato |
| CREATE | COLUMN | quote_revision | INT UNSIGNED; NOT NULL | database/106_quote_mail_response.sql | 9 | condicional/candidato |
| CREATE | COLUMN | token_hash | CHAR(64); NOT NULL | database/106_quote_mail_response.sql | 10 | condicional/candidato |
| CREATE | COLUMN | recipient | VARCHAR(254); NOT NULL | database/106_quote_mail_response.sql | 11 | condicional/candidato |
| CREATE | COLUMN | valid_until | DATE; NOT NULL | database/106_quote_mail_response.sql | 12 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | LONGTEXT; NOT NULL | database/106_quote_mail_response.sql | 13 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/106_quote_mail_response.sql | 14 | condicional/candidato |
| CREATE | COLUMN | decision | ENUM(valores omitidos); NULL | database/106_quote_mail_response.sql | 15 | condicional/candidato |
| CREATE | COLUMN | decision_reason | VARCHAR(500); NULL | database/106_quote_mail_response.sql | 16 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/106_quote_mail_response.sql | 17 | condicional/candidato |
| CREATE | COLUMN | finished_at | TIMESTAMP; nulabilidad no explícita; DEFAULT declarado | database/106_quote_mail_response.sql | 18 | condicional/candidato |
| CREATE | COLUMN | decided_at | TIMESTAMP; nulabilidad no explícita; DEFAULT declarado | database/106_quote_mail_response.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_mail_request | (business_id, request_id) | database/106_quote_mail_response.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_mail_revision | (business_id, quote_id, quote_revision) | database/106_quote_mail_response.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_mail_token | (token_hash) | database/106_quote_mail_response.sql | 22 | condicional/candidato |
| CREATE | KEY | idx_quote_mail_history | (business_id, quote_id, id) | database/106_quote_mail_response.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_mail_business | (business_id) → businesses(id) | database/106_quote_mail_response.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_mail_quote | (quote_id) → quotes(id) | database/106_quote_mail_response.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_mail_actor | (actor_id) → users(id) | database/106_quote_mail_response.sql | 26 | condicional/candidato |
