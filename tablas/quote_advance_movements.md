# quote_advance_movements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_advance_movements | C | backend/private/quotes.php | 140 |
| quote_advance_movements | R | backend/private/advance_refund_qa.php | 67 |
| quote_advance_movements | R | backend/private/bank_reconciliation.php | 35 |
| quote_advance_movements | R | backend/private/bank_reconciliation.php | 36 |
| quote_advance_movements | R | backend/private/bank_transfers.php | 91 |
| quote_advance_movements | R | backend/private/bank_transfers.php | 106 |
| quote_advance_movements | R | backend/private/credit_operations.php | 148 |
| quote_advance_movements | R | backend/private/credit_operations.php | 149 |
| quote_advance_movements | R | backend/private/credit_operations.php | 205 |
| quote_advance_movements | R | backend/private/credit_operations.php | 206 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 93 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 94 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 121 |
| quote_advance_movements | R | backend/private/monthly_collections.php | 122 |
| quote_advance_movements | R | backend/private/quote_advance_uf.php | 32 |
| quote_advance_movements | R | backend/private/quotes.php | 98 |
| quote_advance_movements | R | backend/private/quotes.php | 127 |
| quote_advance_movements | R | backend/private/quotes.php | 316 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-326.md)

## Relaciones históricas de migraciones

- cash_movements → quote_advance_movements (database/025_quote_advances.sql:40)
- quote_advance_movements → cash_sessions (database/025_quote_advances.sql:22)
- quote_advance_movements → habitual_clients (database/025_quote_advances.sql:20)
- quote_advance_movements → quotes (database/025_quote_advances.sql:19)
- quote_advance_movements → users (database/025_quote_advances.sql:21)
- quote_advance_uf_snapshots → quote_advance_movements (database/044_quote_advance_uf_snapshots.sql:16)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/025_quote_advances.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/025_quote_advances.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/025_quote_advances.sql | 4 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/025_quote_advances.sql | 5 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/025_quote_advances.sql | 6 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/025_quote_advances.sql | 7 | condicional/candidato |
| CREATE | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/025_quote_advances.sql | 8 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/025_quote_advances.sql | 9 | condicional/candidato |
| CREATE | COLUMN | method | ENUM(valores omitidos); NOT NULL | database/025_quote_advances.sql | 10 | condicional/candidato |
| CREATE | COLUMN | reference | VARCHAR(120); NULL | database/025_quote_advances.sql | 11 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/025_quote_advances.sql | 12 | condicional/candidato |
| CREATE | COLUMN | cash_session_id | BIGINT UNSIGNED; NULL | database/025_quote_advances.sql | 13 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/025_quote_advances.sql | 14 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/025_quote_advances.sql | 15 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/025_quote_advances.sql | 16 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_advance_request | (business_id, request_id) | database/025_quote_advances.sql | 17 | condicional/candidato |
| CREATE | KEY | idx_quote_advance_quote | (business_id, quote_id, id) | database/025_quote_advances.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_advance_quote | (quote_id) → quotes(id) | database/025_quote_advances.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_advance_client | (client_id) → habitual_clients(id) | database/025_quote_advances.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_advance_actor | (actor_id) → users(id) | database/025_quote_advances.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | fk_quote_advance_session | (cash_session_id) → cash_sessions(id) | database/025_quote_advances.sql | 22 | condicional/candidato |
