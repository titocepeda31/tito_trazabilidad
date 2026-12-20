# bank_statement_entries

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_statement_entries | C | backend/private/bank_reconciliation.php | 126 |
| bank_statement_entries | C | backend/private/bank_statement_import.php | 27 |
| bank_statement_entries | R | backend/private/bank_card_settlements.php | 13 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 91 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 93 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 104 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 124 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 125 |
| bank_statement_entries | R | backend/private/bank_statement_import.php | 25 |
| bank_statement_entries | R | backend/private/bank_statement_import.php | 26 |
| bank_statement_entries | R | backend/private/bank_statement_import.php | 61 |
| bank_statement_entries | R | backend/private/bank_transfers.php | 234 |
| bank_statement_entries | R | backend/private/bank_transfers.php | 247 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-224.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/entries](../procesos/bank_reconciliation-post-reports-bank-reconciliation-entries-116.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)

## Relaciones históricas de migraciones

- bank_card_settlements → bank_statement_entries (database/048_bank_card_settlements.sql:27)
- bank_reconciliation_matches → bank_statement_entries (database/047_bank_reconciliation.sql:49)
- bank_statement_entries → businesses (database/047_bank_reconciliation.sql:18)
- bank_statement_entries → users (database/047_bank_reconciliation.sql:19)
- bank_transfer_receipts → bank_statement_entries (database/100_bank_transfer_receipts.sql:30)

## Triggers declarados

