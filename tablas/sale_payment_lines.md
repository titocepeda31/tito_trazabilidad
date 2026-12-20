# sale_payment_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_payment_lines | C | backend/private/mixed_payments.php | 59 |
| sale_payment_lines | R | backend/private/bank_reconciliation.php | 43 |
| sale_payment_lines | R | backend/private/bank_reconciliation.php | 47 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 83 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 98 |
| sale_payment_lines | R | backend/private/bank_transfers.php | 99 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 67 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 79 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 81 |
| sale_payment_lines | R | backend/private/mixed_refunds.php | 11 |
| sale_payment_lines | R | backend/private/mixed_refunds.php | 38 |
| sale_payment_lines | R | backend/private/monthly_collections.php | 87 |
| sale_payment_lines | R | backend/private/monthly_collections.php | 100 |

## Rutas candidatas

- [GET /cash/current](../procesos/cash_register-get-cash-current-225.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-111.md)
- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-224.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-129.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_payment_lines → businesses (database/093_sale_payment_lines.sql:17)
- sale_payment_lines → sales (database/093_sale_payment_lines.sql:18)
- sale_payment_lines → users (database/093_sale_payment_lines.sql:19)
- sale_refund_lines → sale_payment_lines (database/095_mixed_sale_refund_lines.sql:16)

## Triggers declarados

