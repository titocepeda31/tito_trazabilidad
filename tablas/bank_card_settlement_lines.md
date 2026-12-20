# bank_card_settlement_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_card_settlement_lines | C | backend/private/bank_card_settlements.php | 51 |
| bank_card_settlement_lines | R | backend/private/bank_card_settlements.php | 13 |
| bank_card_settlement_lines | R | backend/private/bank_card_settlements.php | 15 |
| bank_card_settlement_lines | U | backend/private/bank_card_settlements.php | 63 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/card-settlement-reverse](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-reverse-55.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)

## Relaciones históricas de migraciones

- bank_card_settlement_lines → bank_card_settlements (database/048_bank_card_settlements.sql:45)
- bank_card_settlement_lines → businesses (database/048_bank_card_settlements.sql:44)

## Triggers declarados

