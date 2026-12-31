# return_operation_requests

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| return_operation_requests | C | backend/private/return_authorizations.php | 48 |
| return_operation_requests | C | backend/private/return_authorizations.php | 90 |
| return_operation_requests | R | backend/private/management_dashboard.php | 78 |
| return_operation_requests | R | backend/private/return_authorizations.php | 38 |
| return_operation_requests | R | backend/private/return_authorizations.php | 46 |
| return_operation_requests | R | backend/private/return_authorizations.php | 57 |
| return_operation_requests | R | backend/private/return_authorizations.php | 80 |
| return_operation_requests | R | backend/private/return_authorizations.php | 89 |
| return_operation_requests | R | backend/private/return_authorizations.php | 95 |
| return_operation_requests | U | backend/private/return_authorizations.php | 52 |
| return_operation_requests | U | backend/private/return_authorizations.php | 96 |

## Rutas candidatas

- [GET /reports/cashier-home](../procesos/management_dashboard-get-reports-cashier-home-65.md)
- [GET /returns/requests](../procesos/return_authorizations-get-returns-requests-78.md)

## Relaciones históricas de migraciones

- return_operation_requests → businesses (database/109_return_authorizations.sql:49)
- return_operation_requests → customer_returns (database/109_return_authorizations.sql:54)
- return_operation_requests → sales (database/109_return_authorizations.sql:50)
- return_operation_requests → users (database/109_return_authorizations.sql:51)
- return_operation_requests → users (database/109_return_authorizations.sql:52)
- return_operation_requests → users (database/109_return_authorizations.sql:53)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; nulabilidad no explícita; AUTO_INCREMENT | database/109_return_authorizations.sql | 30 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/109_return_authorizations.sql | 30 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 31 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 32 | condicional/candidato |
| CREATE | COLUMN | requested_by | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 33 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/109_return_authorizations.sql | 34 | condicional/candidato |
| CREATE | COLUMN | operation_kind | ENUM(valores omitidos); NOT NULL | database/109_return_authorizations.sql | 35 | condicional/candidato |
| CREATE | COLUMN | payload_json | TEXT; NOT NULL | database/109_return_authorizations.sql | 36 | condicional/candidato |
| CREATE | COLUMN | payload_sha256 | CHAR(64); NOT NULL | database/109_return_authorizations.sql | 37 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 38 | condicional/candidato |
| CREATE | COLUMN | decided_by | BIGINT UNSIGNED; NULL | database/109_return_authorizations.sql | 39 | condicional/candidato |
| CREATE | COLUMN | decision_reason | VARCHAR(250); NULL | database/109_return_authorizations.sql | 40 | condicional/candidato |
| CREATE | COLUMN | decided_at | DATETIME; NULL | database/109_return_authorizations.sql | 41 | condicional/candidato |
| CREATE | COLUMN | executed_by | BIGINT UNSIGNED; NULL | database/109_return_authorizations.sql | 42 | condicional/candidato |
| CREATE | COLUMN | result_return_id | BIGINT UNSIGNED; NULL | database/109_return_authorizations.sql | 43 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 44 | condicional/candidato |
| CREATE | COLUMN | completed_at | DATETIME; NULL | database/109_return_authorizations.sql | 45 | condicional/candidato |
| CREATE | UNIQUE | uq_return_request | (business_id, request_id) | database/109_return_authorizations.sql | 46 | condicional/candidato |
| CREATE | KEY | ix_return_queue | (business_id, status, id) | database/109_return_authorizations.sql | 47 | condicional/candidato |
| CREATE | KEY | ix_return_source | (business_id, sale_id, id) | database/109_return_authorizations.sql | 48 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/109_return_authorizations.sql | 49 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/109_return_authorizations.sql | 50 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (requested_by) → users(id) | database/109_return_authorizations.sql | 51 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (decided_by) → users(id) | database/109_return_authorizations.sql | 52 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (executed_by) → users(id) | database/109_return_authorizations.sql | 53 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (result_return_id) → customer_returns(id) | database/109_return_authorizations.sql | 54 | condicional/candidato |
