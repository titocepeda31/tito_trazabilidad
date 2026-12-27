# bank_transfer_receipts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_receipts | C | backend/private/bank_transfers.php | 264 |
| bank_transfer_receipts | R | backend/private/advance_refund_qa.php | 65 |
| bank_transfer_receipts | R | backend/private/bank_reconciliation.php | 58 |
| bank_transfer_receipts | R | backend/private/bank_reconciliation.php | 110 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 135 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 144 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 169 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 183 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 217 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 239 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 249 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 250 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 285 |
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 315 |
| bank_transfer_receipts | R | backend/private/credit_operations.php | 146 |
| bank_transfer_receipts | R | backend/private/credit_operations.php | 203 |
| bank_transfer_receipts | R | backend/private/monthly_collections.php | 92 |
| bank_transfer_receipts | R | backend/private/monthly_collections.php | 119 |

## Rutas candidatas

- [GET /credit/bank-transfers](../procesos/bank_transfers-get-credit-bank-transfers-191.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-321.md)

## Relaciones históricas de migraciones

- bank_transfer_allocations → bank_transfer_receipts (database/100_bank_transfer_receipts.sql:71)
- bank_transfer_batches → bank_transfer_receipts (database/100_bank_transfer_receipts.sql:48)
- bank_transfer_receipts → bank_statement_entries (database/100_bank_transfer_receipts.sql:30)
- bank_transfer_receipts → businesses (database/100_bank_transfer_receipts.sql:28)
- bank_transfer_receipts → habitual_clients (database/100_bank_transfer_receipts.sql:31)
- bank_transfer_receipts → users (database/100_bank_transfer_receipts.sql:29)
- bank_transfer_receipts → users (database/100_bank_transfer_receipts.sql:32)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/100_bank_transfer_receipts.sql | 5 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/100_bank_transfer_receipts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | bank_entry_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | bank_account_key | VARCHAR(80); NOT NULL | database/100_bank_transfer_receipts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | bank_reference | VARCHAR(120); NOT NULL | database/100_bank_transfer_receipts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | received_on | DATE; NOT NULL | database/100_bank_transfer_receipts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/100_bank_transfer_receipts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/100_bank_transfer_receipts.sql | 15 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/100_bank_transfer_receipts.sql | 16 | condicional/candidato |
| CREATE | COLUMN | cancelled_by | BIGINT UNSIGNED; NULL | database/100_bank_transfer_receipts.sql | 17 | condicional/candidato |
| CREATE | COLUMN | cancelled_at | TIMESTAMP; nulabilidad no explícita; DEFAULT declarado | database/100_bank_transfer_receipts.sql | 18 | condicional/candidato |
| CREATE | COLUMN | cancellation_reason | VARCHAR(250); NULL | database/100_bank_transfer_receipts.sql | 19 | condicional/candidato |
| CREATE | COLUMN | cancellation_request_id | CHAR(36); NULL | database/100_bank_transfer_receipts.sql | 20 | condicional/candidato |
| CREATE | COLUMN | cancellation_payload_hash | CHAR(64); NULL | database/100_bank_transfer_receipts.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_transfer_cancel_request | (business_id, cancellation_request_id) | database/100_bank_transfer_receipts.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_transfer_bank_entry | (bank_entry_id) | database/100_bank_transfer_receipts.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_transfer_bank_reference | (business_id, bank_reference) | database/100_bank_transfer_receipts.sql | 25 | condicional/candidato |
| CREATE | UNIQUE | uq_transfer_receipt_request | (business_id, request_id) | database/100_bank_transfer_receipts.sql | 26 | condicional/candidato |
| CREATE | KEY | idx_transfer_client | (business_id, client_id, id) | database/100_bank_transfer_receipts.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/100_bank_transfer_receipts.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (cancelled_by) → users(id) | database/100_bank_transfer_receipts.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (bank_entry_id) → bank_statement_entries(id) | database/100_bank_transfer_receipts.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (client_id) → habitual_clients(id) | database/100_bank_transfer_receipts.sql | 31 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/100_bank_transfer_receipts.sql | 32 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/100_bank_transfer_receipts.sql | 33 | condicional/candidato |
