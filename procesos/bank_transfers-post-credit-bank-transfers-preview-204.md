# POST /credit/bank-transfers/preview

backend/private/bank_transfers.php:204

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_receipts | R | backend/private/bank_transfers.php | 213 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_allocations | R | backend/private/bank_transfers.php | 81 |
| businesses | R | backend/private/origin_catalog.php | 38 |
| credit_accounts | R | backend/private/credit_operations.php | 60 |
| credit_adjustments | R | backend/private/credit_operations.php | 16 |
| credit_initial_payment_lines | R | backend/private/credit_mixed_initial.php | 37 |
| credit_payments | R | backend/private/bank_transfers.php | 81 |
| credit_payments | R | backend/private/credit_mixed_initial.php | 37 |
| credit_payments | R | backend/private/credit_operations.php | 18 |
| credit_refunds | R | backend/private/credit_operations.php | 20 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 109 |
| sales | R | backend/private/credit_operations.php | 60 |
