# POST /cash/fund-discrepancies

backend/private/cash_register.php:491

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/cash_register.php | 504 |
| cash_drawers | R | backend/private/cash_register.php | 512 |
| cash_fund_discrepancies | C | backend/private/cash_register.php | 519 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 505 |
| cash_sessions | R | backend/private/cash_register.php | 516 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 254 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| onesignal_push_subscriptions | R | backend/private/cash_register.php | 259 |
| users | R | backend/private/cash_register.php | 259 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
