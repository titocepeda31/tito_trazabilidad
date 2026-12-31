# POST /cash/sessions/open

backend/private/cash_register.php:551

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/cash_register.php | 565 |
| cash_drawers | R | backend/private/cash_register.php | 569 |
| cash_sessions | C | backend/private/cash_register.php | 583 |
| cash_sessions | R | backend/private/cash_register.php | 573 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 254 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
