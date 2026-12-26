# bank_transfer_allocations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_allocations | C | backend/private/bank_transfers.php | 333 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 76 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 84 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 90 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 105 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 169 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 184 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 280 |
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 286 |
| bank_transfer_allocations | U | backend/private/bank_transfers.php | 299 |

## Rutas candidatas

- [GET /credit/bank-transfers](../procesos/bank_transfers-get-credit-bank-transfers-191.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- bank_transfer_allocations → bank_transfer_batches (database/100_bank_transfer_receipts.sql:72)
- bank_transfer_allocations → bank_transfer_receipts (database/100_bank_transfer_receipts.sql:71)
- bank_transfer_allocations → businesses (database/100_bank_transfer_receipts.sql:70)
- bank_transfer_allocations → credit_accounts (database/100_bank_transfer_receipts.sql:73)
- bank_transfer_allocations → credit_payments (database/100_bank_transfer_receipts.sql:74)
- bank_transfer_allocations → users (database/100_bank_transfer_receipts.sql:67)
- bank_transfer_allocations → users (database/100_bank_transfer_receipts.sql:75)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/100_bank_transfer_receipts.sql | 53 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/100_bank_transfer_receipts.sql | 53 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 54 | condicional/candidato |
| CREATE | COLUMN | transfer_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 55 | condicional/candidato |
| CREATE | COLUMN | batch_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 56 | condicional/candidato |
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 57 | condicional/candidato |
| CREATE | COLUMN | payment_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 58 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 59 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/100_bank_transfer_receipts.sql | 60 | condicional/candidato |
| CREATE | COLUMN | reversed_by | BIGINT UNSIGNED; NULL | database/100_bank_transfer_receipts.sql | 61 | condicional/candidato |
| CREATE | COLUMN | reversed_at | TIMESTAMP; nulabilidad no explícita; DEFAULT declarado | database/100_bank_transfer_receipts.sql | 62 | condicional/candidato |
| CREATE | COLUMN | reverse_reason | VARCHAR(250); NULL | database/100_bank_transfer_receipts.sql | 63 | condicional/candidato |
| CREATE | COLUMN | reverse_request_id | CHAR(36); NULL | database/100_bank_transfer_receipts.sql | 64 | condicional/candidato |
| CREATE | COLUMN | reverse_payload_hash | CHAR(64); NULL | database/100_bank_transfer_receipts.sql | 65 | condicional/candidato |
| CREATE | UNIQUE | uq_transfer_allocation_reverse | (business_id, reverse_request_id) | database/100_bank_transfer_receipts.sql | 66 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reversed_by) → users(id) | database/100_bank_transfer_receipts.sql | 67 | condicional/candidato |
| CREATE | UNIQUE | uq_transfer_payment | (payment_id) | database/100_bank_transfer_receipts.sql | 68 | condicional/candidato |
| CREATE | KEY | idx_transfer_allocations | (business_id, transfer_id, id) | database/100_bank_transfer_receipts.sql | 69 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/100_bank_transfer_receipts.sql | 70 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (transfer_id) → bank_transfer_receipts(id) | database/100_bank_transfer_receipts.sql | 71 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (batch_id) → bank_transfer_batches(id) | database/100_bank_transfer_receipts.sql | 72 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_accounts(id) | database/100_bank_transfer_receipts.sql | 73 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (payment_id) → credit_payments(id) | database/100_bank_transfer_receipts.sql | 74 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/100_bank_transfer_receipts.sql | 75 | condicional/candidato |
