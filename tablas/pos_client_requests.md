# pos_client_requests

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| pos_client_requests | C | backend/private/pos_clients.php | 39 |
| pos_client_requests | R | backend/private/pos_clients.php | 33 |

## Rutas candidatas

- [POST /sales/clients](../procesos/pos_clients-post-sales-clients-24.md)

## Relaciones históricas de migraciones

- pos_client_requests → businesses (database/089_pos_client_requests.sql:14)
- pos_client_requests → cash_sessions (database/089_pos_client_requests.sql:17)
- pos_client_requests → habitual_clients (database/089_pos_client_requests.sql:18)
- pos_client_requests → users (database/089_pos_client_requests.sql:15)
- pos_client_requests → warehouses (database/089_pos_client_requests.sql:16)

## Triggers declarados

