# bank_card_settlements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_card_settlements | C | backend/private/bank_card_settlements.php | 49 |
| bank_card_settlements | R | backend/private/bank_card_settlements.php | 13 |
| bank_card_settlements | R | backend/private/bank_card_settlements.php | 15 |
| bank_card_settlements | R | backend/private/bank_card_settlements.php | 44 |
| bank_card_settlements | R | backend/private/bank_card_settlements.php | 61 |
| bank_card_settlements | U | backend/private/bank_card_settlements.php | 62 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/card-settlement-reverse](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-reverse-55.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)

## Relaciones históricas de migraciones

- bank_card_settlement_lines → bank_card_settlements (database/048_bank_card_settlements.sql:45)
- bank_card_settlements → bank_statement_entries (database/048_bank_card_settlements.sql:27)
- bank_card_settlements → businesses (database/048_bank_card_settlements.sql:26)
- bank_card_settlements → users (database/048_bank_card_settlements.sql:28)
- bank_card_settlements → users (database/048_bank_card_settlements.sql:29)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/048_bank_card_settlements.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/048_bank_card_settlements.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 4 | condicional/candidato |
| CREATE | COLUMN | bank_entry_id | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 5 | condicional/candidato |
| CREATE | COLUMN | period_month | CHAR(7); NOT NULL | database/048_bank_card_settlements.sql | 6 | condicional/candidato |
| CREATE | COLUMN | gross_clp | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 7 | condicional/candidato |
| CREATE | COLUMN | fee_clp | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 8 | condicional/candidato |
| CREATE | COLUMN | net_clp | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 9 | condicional/candidato |
| CREATE | COLUMN | provider_reference | VARCHAR(120); NOT NULL | database/048_bank_card_settlements.sql | 10 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/048_bank_card_settlements.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/048_bank_card_settlements.sql | 12 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/048_bank_card_settlements.sql | 13 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/048_bank_card_settlements.sql | 14 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/048_bank_card_settlements.sql | 15 | condicional/candidato |
| CREATE | COLUMN | active_slot | TINYINT UNSIGNED; NULL; DEFAULT declarado | database/048_bank_card_settlements.sql | 16 | condicional/candidato |
| CREATE | COLUMN | reversed_by | BIGINT UNSIGNED; NULL | database/048_bank_card_settlements.sql | 17 | condicional/candidato |
| CREATE | COLUMN | reversed_at | TIMESTAMP; nulabilidad no explícita; DEFAULT declarado | database/048_bank_card_settlements.sql | 18 | condicional/candidato |
| CREATE | COLUMN | reverse_reason | VARCHAR(250); NULL | database/048_bank_card_settlements.sql | 19 | condicional/candidato |
| CREATE | COLUMN | reverse_request_id | CHAR(36); NULL | database/048_bank_card_settlements.sql | 20 | condicional/candidato |
| CREATE | COLUMN | reverse_payload_hash | CHAR(64); NULL | database/048_bank_card_settlements.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_card_settlement_entry | (business_id, bank_entry_id, active_slot) | database/048_bank_card_settlements.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_card_settlement_request | (business_id, request_id) | database/048_bank_card_settlements.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_card_settlement_reverse | (business_id, reverse_request_id) | database/048_bank_card_settlements.sql | 24 | condicional/candidato |
| CREATE | KEY | idx_card_settlement_period | (business_id, period_month, id) | database/048_bank_card_settlements.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/048_bank_card_settlements.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (bank_entry_id) → bank_statement_entries(id) | database/048_bank_card_settlements.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/048_bank_card_settlements.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reversed_by) → users(id) | database/048_bank_card_settlements.sql | 29 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/048_bank_card_settlements.sql | 30 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/048_bank_card_settlements.sql | 31 | condicional/candidato |
