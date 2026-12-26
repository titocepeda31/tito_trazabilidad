# POST /credit/cheques

backend/private/credit_cheques.php:63

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_cheques | C | backend/private/credit_cheques.php | 77 |
| credit_cheques | R | backend/private/credit_cheques.php | 74 |
| credit_cheques | R | backend/private/credit_cheques.php | 76 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/origin_catalog.php | 38 |
| credit_accounts | R | backend/private/credit_operations.php | 61 |
| credit_adjustments | R | backend/private/credit_operations.php | 17 |
| credit_cheque_events | C | backend/private/credit_cheques.php | 40 |
| credit_cheque_events | R | backend/private/credit_cheques.php | 33 |
| credit_payments | R | backend/private/credit_operations.php | 19 |
| credit_refunds | R | backend/private/credit_operations.php | 21 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 109 |
| sales | R | backend/private/credit_operations.php | 61 |
