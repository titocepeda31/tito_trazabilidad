# bank_reconciliation_matches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_reconciliation_matches | C | backend/private/bank_reconciliation.php | 148 |
| bank_reconciliation_matches | R | backend/private/bank_reconciliation.php | 99 |
| bank_reconciliation_matches | R | backend/private/bank_reconciliation.php | 141 |
| bank_reconciliation_matches | R | backend/private/bank_reconciliation.php | 157 |
| bank_reconciliation_matches | R | backend/private/bank_transfers.php | 148 |
| bank_reconciliation_matches | R | backend/private/bank_transfers.php | 292 |
| bank_reconciliation_matches | R | backend/private/credit_cheques.php | 101 |
| bank_reconciliation_matches | U | backend/private/bank_reconciliation.php | 158 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/bank-reconciliation/reverse](../procesos/bank_reconciliation-post-reports-bank-reconciliation-reverse-151.md)
- [POST /sales](../procesos/index-post-sales-289.md)

## Relaciones históricas de migraciones

- bank_reconciliation_matches → bank_statement_entries (database/047_bank_reconciliation.sql:49)
- bank_reconciliation_matches → businesses (database/047_bank_reconciliation.sql:48)
- bank_reconciliation_matches → users (database/047_bank_reconciliation.sql:50)
- bank_reconciliation_matches → users (database/047_bank_reconciliation.sql:51)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/047_bank_reconciliation.sql | 23 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/047_bank_reconciliation.sql | 23 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 24 | condicional/candidato |
| CREATE | COLUMN | bank_entry_id | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 25 | condicional/candidato |
| CREATE | COLUMN | source_kind | ENUM(valores omitidos); NOT NULL | database/047_bank_reconciliation.sql | 26 | condicional/candidato |
| CREATE | COLUMN | source_id | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 27 | condicional/candidato |
| CREATE | COLUMN | source_amount_clp | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 28 | condicional/candidato |
| CREATE | COLUMN | source_method | ENUM(valores omitidos); NOT NULL | database/047_bank_reconciliation.sql | 29 | condicional/candidato |
| CREATE | COLUMN | source_direction | ENUM(valores omitidos); NOT NULL | database/047_bank_reconciliation.sql | 30 | condicional/candidato |
| CREATE | COLUMN | source_on | DATE; NOT NULL | database/047_bank_reconciliation.sql | 31 | condicional/candidato |
| CREATE | COLUMN | fee_clp | BIGINT UNSIGNED; NOT NULL; DEFAULT declarado | database/047_bank_reconciliation.sql | 32 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/047_bank_reconciliation.sql | 33 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 34 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/047_bank_reconciliation.sql | 35 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/047_bank_reconciliation.sql | 36 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/047_bank_reconciliation.sql | 37 | condicional/candidato |
| CREATE | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/047_bank_reconciliation.sql | 38 | condicional/candidato |
| CREATE | COLUMN | reversed_by | BIGINT UNSIGNED; NULL | database/047_bank_reconciliation.sql | 39 | condicional/candidato |
| CREATE | COLUMN | reversed_at | TIMESTAMP; nulabilidad no explícita; DEFAULT declarado | database/047_bank_reconciliation.sql | 40 | condicional/candidato |
| CREATE | COLUMN | reverse_reason | VARCHAR(250); NULL | database/047_bank_reconciliation.sql | 41 | condicional/candidato |
| CREATE | COLUMN | reverse_request_id | CHAR(36); NULL | database/047_bank_reconciliation.sql | 42 | condicional/candidato |
| CREATE | COLUMN | reverse_payload_hash | CHAR(64); NULL | database/047_bank_reconciliation.sql | 43 | condicional/candidato |
| CREATE | UNIQUE | uq_bank_match_source | (business_id, source_kind, source_id, active_slot) | database/047_bank_reconciliation.sql | 44 | condicional/candidato |
| CREATE | UNIQUE | uq_bank_match_entry | (business_id, bank_entry_id, active_slot) | database/047_bank_reconciliation.sql | 45 | condicional/candidato |
| CREATE | UNIQUE | uq_bank_match_request | (business_id, request_id) | database/047_bank_reconciliation.sql | 46 | condicional/candidato |
| CREATE | UNIQUE | uq_bank_match_reverse | (business_id, reverse_request_id) | database/047_bank_reconciliation.sql | 47 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/047_bank_reconciliation.sql | 48 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (bank_entry_id) → bank_statement_entries(id) | database/047_bank_reconciliation.sql | 49 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/047_bank_reconciliation.sql | 50 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reversed_by) → users(id) | database/047_bank_reconciliation.sql | 51 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/047_bank_reconciliation.sql | 52 | condicional/candidato |
| MODIFY | COLUMN | source_kind | ENUM(valores omitidos); NOT NULL | database/094_mixed_payment_bank_sources.sql | 6 | declarado |
| MODIFY | COLUMN | source_kind | ENUM(valores omitidos); NOT NULL | database/095_mixed_sale_refund_lines.sql | 21 | declarado |
| MODIFY | COLUMN | source_kind | ENUM(valores omitidos); NOT NULL | database/100_bank_transfer_receipts.sql | 93 | declarado |
