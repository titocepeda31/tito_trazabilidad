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

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/card-settlement-reverse](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-reverse-55.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)

## Relaciones históricas de migraciones

- bank_card_settlement_lines → bank_card_settlements (database/048_bank_card_settlements.sql:45)
- bank_card_settlements → bank_statement_entries (database/048_bank_card_settlements.sql:27)
- bank_card_settlements → businesses (database/048_bank_card_settlements.sql:26)
- bank_card_settlements → users (database/048_bank_card_settlements.sql:28)
- bank_card_settlements → users (database/048_bank_card_settlements.sql:29)

## Triggers declarados

