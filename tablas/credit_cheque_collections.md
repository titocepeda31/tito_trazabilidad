# credit_cheque_collections

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_cheque_collections | C | backend/private/credit_cheque_collections.php | 22 |
| credit_cheque_collections | R | backend/private/bank_reconciliation.php | 51 |
| credit_cheque_collections | R | backend/private/bank_transfers.php | 92 |
| credit_cheque_collections | R | backend/private/credit_cheques.php | 89 |
| credit_cheque_collections | R | backend/private/monthly_collections.php | 103 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-229.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-290.md)

## Relaciones históricas de migraciones

- credit_cheque_collections → businesses (database/099_credit_cheque_collections.sql:13)
- credit_cheque_collections → credit_accounts (database/099_credit_cheque_collections.sql:14)
- credit_cheque_collections → credit_cheques (database/099_credit_cheque_collections.sql:12)
- credit_cheque_collections → credit_payments (database/099_credit_cheque_collections.sql:15)
- credit_cheque_collections → users (database/099_credit_cheque_collections.sql:16)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | cheque_id | BIGINT UNSIGNED; NOT NULL | database/099_credit_cheque_collections.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (cheque_id) | database/099_credit_cheque_collections.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/099_credit_cheque_collections.sql | 5 | condicional/candidato |
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/099_credit_cheque_collections.sql | 6 | condicional/candidato |
| CREATE | COLUMN | payment_id | BIGINT UNSIGNED; NOT NULL | database/099_credit_cheque_collections.sql | 7 | condicional/candidato |
| CREATE | COLUMN | collected_by | BIGINT UNSIGNED; NOT NULL | database/099_credit_cheque_collections.sql | 8 | condicional/candidato |
| CREATE | COLUMN | collected_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/099_credit_cheque_collections.sql | 9 | condicional/candidato |
| CREATE | UNIQUE | uq_cheque_collection_payment | (payment_id) | database/099_credit_cheque_collections.sql | 10 | condicional/candidato |
| CREATE | KEY | idx_cheque_collection_account | (business_id, account_id) | database/099_credit_cheque_collections.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (cheque_id) → credit_cheques(id) | database/099_credit_cheque_collections.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/099_credit_cheque_collections.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_accounts(id) | database/099_credit_cheque_collections.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (payment_id) → credit_payments(id) | database/099_credit_cheque_collections.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (collected_by) → users(id) | database/099_credit_cheque_collections.sql | 16 | condicional/candidato |
