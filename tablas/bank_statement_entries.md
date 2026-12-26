# bank_statement_entries

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_statement_entries | C | backend/private/bank_reconciliation.php | 132 |
| bank_statement_entries | C | backend/private/bank_statement_import.php | 27 |
| bank_statement_entries | R | backend/private/bank_card_settlements.php | 13 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 97 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 99 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 110 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 130 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 131 |
| bank_statement_entries | R | backend/private/bank_statement_import.php | 25 |
| bank_statement_entries | R | backend/private/bank_statement_import.php | 26 |
| bank_statement_entries | R | backend/private/bank_statement_import.php | 61 |
| bank_statement_entries | R | backend/private/bank_transfers.php | 151 |
| bank_statement_entries | R | backend/private/bank_transfers.php | 244 |
| bank_statement_entries | R | backend/private/bank_transfers.php | 257 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/entries](../procesos/bank_reconciliation-post-reports-bank-reconciliation-entries-122.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- bank_card_settlements → bank_statement_entries (database/048_bank_card_settlements.sql:27)
- bank_reconciliation_matches → bank_statement_entries (database/047_bank_reconciliation.sql:49)
- bank_statement_entries → businesses (database/047_bank_reconciliation.sql:18)
- bank_statement_entries → users (database/047_bank_reconciliation.sql:19)
- bank_transfer_receipts → bank_statement_entries (database/100_bank_transfer_receipts.sql:30)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/047_bank_reconciliation.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/047_bank_reconciliation.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 4 | condicional/candidato |
| CREATE | COLUMN | account_label | VARCHAR(80); NOT NULL | database/047_bank_reconciliation.sql | 5 | condicional/candidato |
| CREATE | COLUMN | bank_reference | VARCHAR(120); NOT NULL | database/047_bank_reconciliation.sql | 6 | condicional/candidato |
| CREATE | COLUMN | booked_on | DATE; NOT NULL | database/047_bank_reconciliation.sql | 7 | condicional/candidato |
| CREATE | COLUMN | direction | ENUM(valores omitidos); NOT NULL | database/047_bank_reconciliation.sql | 8 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 9 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(250); NULL | database/047_bank_reconciliation.sql | 10 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/047_bank_reconciliation.sql | 11 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/047_bank_reconciliation.sql | 12 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/047_bank_reconciliation.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/047_bank_reconciliation.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_bank_entry_reference | (business_id, account_label, bank_reference) | database/047_bank_reconciliation.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_bank_entry_request | (business_id, request_id) | database/047_bank_reconciliation.sql | 16 | condicional/candidato |
| CREATE | KEY | idx_bank_entry_date | (business_id, booked_on) | database/047_bank_reconciliation.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/047_bank_reconciliation.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/047_bank_reconciliation.sql | 19 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/047_bank_reconciliation.sql | 20 | condicional/candidato |
