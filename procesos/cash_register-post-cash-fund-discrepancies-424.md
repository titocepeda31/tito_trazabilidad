# POST /cash/fund-discrepancies

backend/private/cash_register.php:424

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/cash_register.php | 437 |
| cash_drawers | R | backend/private/cash_register.php | 445 |
| cash_fund_discrepancies | C | backend/private/cash_register.php | 452 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 438 |
| cash_sessions | R | backend/private/cash_register.php | 449 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 231 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| onesignal_push_subscriptions | R | backend/private/cash_register.php | 236 |
| users | R | backend/private/cash_register.php | 236 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
