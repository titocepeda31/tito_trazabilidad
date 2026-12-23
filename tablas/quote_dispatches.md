# quote_dispatches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_dispatches | C | backend/private/quotes.php | 770 |
| quote_dispatches | R | backend/private/dte_dispatch_guides.php | 40 |
| quote_dispatches | R | backend/private/dte_dispatch_guides.php | 65 |
| quote_dispatches | R | backend/private/dte_dispatch_guides.php | 70 |
| quote_dispatches | R | backend/private/habitual_credit.php | 166 |
| quote_dispatches | R | backend/private/quotes.php | 109 |
| quote_dispatches | R | backend/private/quotes.php | 257 |
| quote_dispatches | R | backend/private/quotes.php | 612 |

## Rutas candidatas

- [GET /dte/dispatch-guides](../procesos/dte_dispatch_guides-get-dte-dispatch-guides-62.md)

## Relaciones históricas de migraciones

- dte_dispatch_guide_drafts → quote_dispatches (database/058_dte_dispatch_guide_drafts.sql:27)
- dte_guide_attempts → quote_dispatches (database/069_dte_guide_attempts.sql:30)
- quote_dispatches → quotes (database/021_quote_partial_dispatch.sql:25)
- quote_dispatches → sales (database/021_quote_partial_dispatch.sql:27)
- quote_dispatches → serial_reservations (database/021_quote_partial_dispatch.sql:26)
- quote_dispatches → users (database/021_quote_partial_dispatch.sql:28)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/021_quote_partial_dispatch.sql | 12 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/021_quote_partial_dispatch.sql | 12 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/021_quote_partial_dispatch.sql | 13 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/021_quote_partial_dispatch.sql | 14 | condicional/candidato |
| CREATE | COLUMN | reservation_id | BIGINT UNSIGNED; NOT NULL | database/021_quote_partial_dispatch.sql | 15 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/021_quote_partial_dispatch.sql | 16 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/021_quote_partial_dispatch.sql | 17 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/021_quote_partial_dispatch.sql | 18 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/021_quote_partial_dispatch.sql | 19 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/021_quote_partial_dispatch.sql | 20 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/021_quote_partial_dispatch.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_dispatch_sale | (sale_id) | database/021_quote_partial_dispatch.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_dispatch_request | (business_id, request_id) | database/021_quote_partial_dispatch.sql | 23 | condicional/candidato |
| CREATE | KEY | idx_quote_dispatch_quote | (business_id, quote_id, id) | database/021_quote_partial_dispatch.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | fk_qdispatch_quote | (quote_id) → quotes(id) | database/021_quote_partial_dispatch.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | fk_qdispatch_res | (business_id, reservation_id) → serial_reservations(business_id, id) | database/021_quote_partial_dispatch.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_qdispatch_sale | (sale_id) → sales(id) | database/021_quote_partial_dispatch.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | fk_qdispatch_actor | (actor_id) → users(id) | database/021_quote_partial_dispatch.sql | 28 | condicional/candidato |
