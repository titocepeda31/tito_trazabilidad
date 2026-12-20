# credit_cheque_collections

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_cheque_collections | C | backend/private/credit_cheque_collections.php | 22 |
| credit_cheque_collections | R | backend/private/bank_reconciliation.php | 51 |
| credit_cheque_collections | R | backend/private/bank_transfers.php | 86 |
| credit_cheque_collections | R | backend/private/credit_cheques.php | 89 |
| credit_cheque_collections | R | backend/private/monthly_collections.php | 103 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-224.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- credit_cheque_collections → businesses (database/099_credit_cheque_collections.sql:13)
- credit_cheque_collections → credit_accounts (database/099_credit_cheque_collections.sql:14)
- credit_cheque_collections → credit_cheques (database/099_credit_cheque_collections.sql:12)
- credit_cheque_collections → credit_payments (database/099_credit_cheque_collections.sql:15)
- credit_cheque_collections → users (database/099_credit_cheque_collections.sql:16)

## Triggers declarados

