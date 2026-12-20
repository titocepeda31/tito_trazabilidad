# bank_reconciliation_matches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_reconciliation_matches | C | backend/private/bank_reconciliation.php | 142 |
| bank_reconciliation_matches | R | backend/private/bank_reconciliation.php | 93 |
| bank_reconciliation_matches | R | backend/private/bank_reconciliation.php | 135 |
| bank_reconciliation_matches | R | backend/private/bank_reconciliation.php | 151 |
| bank_reconciliation_matches | R | backend/private/bank_transfers.php | 287 |
| bank_reconciliation_matches | R | backend/private/credit_cheques.php | 101 |
| bank_reconciliation_matches | U | backend/private/bank_reconciliation.php | 152 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)
- [POST /reports/bank-reconciliation/reverse](../procesos/bank_reconciliation-post-reports-bank-reconciliation-reverse-145.md)

## Relaciones históricas de migraciones

- bank_reconciliation_matches → bank_statement_entries (database/047_bank_reconciliation.sql:49)
- bank_reconciliation_matches → businesses (database/047_bank_reconciliation.sql:48)
- bank_reconciliation_matches → users (database/047_bank_reconciliation.sql:50)
- bank_reconciliation_matches → users (database/047_bank_reconciliation.sql:51)

## Triggers declarados

