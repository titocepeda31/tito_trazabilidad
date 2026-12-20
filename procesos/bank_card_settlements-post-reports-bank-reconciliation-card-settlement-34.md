# POST /reports/bank-reconciliation/card-settlement

backend/private/bank_card_settlements.php:34

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_card_settlement_lines | C | backend/private/bank_card_settlements.php | 51 |
| bank_card_settlements | C | backend/private/bank_card_settlements.php | 49 |
| bank_card_settlements | R | backend/private/bank_card_settlements.php | 44 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_card_settlement_lines | R | backend/private/bank_card_settlements.php | 13 |
| bank_card_settlement_lines | R | backend/private/bank_card_settlements.php | 15 |
| bank_card_settlements | R | backend/private/bank_card_settlements.php | 13 |
| bank_card_settlements | R | backend/private/bank_card_settlements.php | 15 |
| bank_reconciliation_matches | R | backend/private/bank_reconciliation.php | 93 |
| bank_statement_entries | R | backend/private/bank_card_settlements.php | 13 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 91 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 93 |
| bank_statement_entries | R | backend/private/bank_reconciliation.php | 104 |
| bank_transfer_receipts | R | backend/private/bank_reconciliation.php | 58 |
| bank_transfer_receipts | R | backend/private/bank_reconciliation.php | 104 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| credit_accounts | R | backend/private/bank_reconciliation.php | 33 |
| credit_accounts | R | backend/private/bank_reconciliation.php | 43 |
| credit_accounts | R | backend/private/bank_reconciliation.php | 51 |
| credit_cheque_collections | R | backend/private/bank_reconciliation.php | 51 |
| credit_payments | R | backend/private/bank_reconciliation.php | 51 |
| customer_returns | R | backend/private/bank_reconciliation.php | 38 |
| customer_returns | R | backend/private/bank_reconciliation.php | 47 |
| quote_advance_movements | R | backend/private/bank_reconciliation.php | 35 |
| quote_advance_movements | R | backend/private/bank_reconciliation.php | 36 |
| sale_payment_lines | R | backend/private/bank_reconciliation.php | 43 |
| sale_payment_lines | R | backend/private/bank_reconciliation.php | 47 |
| sale_refund_lines | R | backend/private/bank_reconciliation.php | 47 |
| sales | R | backend/private/bank_reconciliation.php | 33 |
| sales | R | backend/private/bank_reconciliation.php | 43 |
