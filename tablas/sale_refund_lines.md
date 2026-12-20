# sale_refund_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_refund_lines | C | backend/private/mixed_refunds.php | 53 |
| sale_refund_lines | R | backend/private/bank_reconciliation.php | 47 |
| sale_refund_lines | R | backend/private/mixed_refunds.php | 11 |
| sale_refund_lines | R | backend/private/mixed_refunds.php | 38 |
| sale_refund_lines | R | backend/private/monthly_collections.php | 100 |

## Rutas candidatas

- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- sale_refund_lines → businesses (database/095_mixed_sale_refund_lines.sql:14)
- sale_refund_lines → customer_returns (database/095_mixed_sale_refund_lines.sql:15)
- sale_refund_lines → sale_payment_lines (database/095_mixed_sale_refund_lines.sql:16)
- sale_refund_lines → users (database/095_mixed_sale_refund_lines.sql:17)

## Triggers declarados

