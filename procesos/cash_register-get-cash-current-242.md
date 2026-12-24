# GET /cash/current

backend/private/cash_register.php:242

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_sessions | R | backend/private/cash_register.php | 246 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_movements | R | backend/private/cash_register.php | 164 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| customer_returns | R | backend/private/cash_register.php | 194 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 104 |
| sale_payment_lines | R | backend/private/mixed_payments.php | 106 |
| sales | R | backend/private/mixed_payments.php | 99 |
| sales | R | backend/private/mixed_payments.php | 104 |
| sales | R | backend/private/mixed_payments.php | 106 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
