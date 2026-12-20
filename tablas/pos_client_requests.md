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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/089_pos_client_requests.sql | 4 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/089_pos_client_requests.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/089_pos_client_requests.sql | 6 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/089_pos_client_requests.sql | 7 | condicional/candidato |
| CREATE | COLUMN | cash_session_id | BIGINT UNSIGNED; NOT NULL | database/089_pos_client_requests.sql | 8 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/089_pos_client_requests.sql | 9 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/089_pos_client_requests.sql | 10 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/089_pos_client_requests.sql | 11 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id, request_id) | database/089_pos_client_requests.sql | 12 | condicional/candidato |
| CREATE | KEY | idx_pos_client_actor | (business_id, actor_id, created_at) | database/089_pos_client_requests.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | fk_pos_client_business | (business_id) → businesses(id) | database/089_pos_client_requests.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | fk_pos_client_actor | (actor_id) → users(id) | database/089_pos_client_requests.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_pos_client_warehouse | (warehouse_id) → warehouses(id) | database/089_pos_client_requests.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_pos_client_session | (cash_session_id) → cash_sessions(id) | database/089_pos_client_requests.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | fk_pos_client_client | (client_id) → habitual_clients(id) | database/089_pos_client_requests.sql | 18 | condicional/candidato |
