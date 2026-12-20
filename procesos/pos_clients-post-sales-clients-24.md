# POST /sales/clients

backend/private/pos_clients.php:24

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| habitual_clients | C | backend/private/pos_clients.php | 37 |
| habitual_clients | R | backend/private/pos_clients.php | 33 |
| pos_client_requests | C | backend/private/pos_clients.php | 39 |
| pos_client_requests | R | backend/private/pos_clients.php | 33 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/origin_catalog.php | 38 |
| cash_drawers | R | backend/private/cash_register.php | 88 |
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_sessions | R | backend/private/cash_register.php | 88 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| users | R | backend/private/warehouses.php | 118 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
