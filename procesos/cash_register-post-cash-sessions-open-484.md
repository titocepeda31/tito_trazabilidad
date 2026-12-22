# POST /cash/sessions/open

backend/private/cash_register.php:484

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/cash_register.php | 498 |
| cash_drawers | R | backend/private/cash_register.php | 502 |
| cash_sessions | C | backend/private/cash_register.php | 516 |
| cash_sessions | R | backend/private/cash_register.php | 506 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 231 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
