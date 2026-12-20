# dte_retry_decisions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_retry_decisions | C | backend/private/dte_retry_requests.php | 74 |
| dte_retry_decisions | R | backend/private/dte_attempt_history.php | 36 |
| dte_retry_decisions | R | backend/private/dte_retry_requests.php | 27 |
| dte_retry_decisions | R | backend/private/dte_retry_requests.php | 65 |
| dte_retry_decisions | R | backend/private/dte_retry_requests.php | 69 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_retry_decisions → businesses (database/076_dte_retry_requests.sql:35)
- dte_retry_decisions → dte_retry_requests (database/076_dte_retry_requests.sql:36)
- dte_retry_decisions → users (database/076_dte_retry_requests.sql:37)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/076_dte_retry_requests.sql | 24 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/076_dte_retry_requests.sql | 24 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/076_dte_retry_requests.sql | 25 | condicional/candidato |
| CREATE | COLUMN | retry_id | BIGINT UNSIGNED; NOT NULL | database/076_dte_retry_requests.sql | 26 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/076_dte_retry_requests.sql | 27 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/076_dte_retry_requests.sql | 28 | condicional/candidato |
| CREATE | COLUMN | request_sha256 | CHAR(64); NOT NULL | database/076_dte_retry_requests.sql | 29 | condicional/candidato |
| CREATE | COLUMN | decision | ENUM(valores omitidos); NOT NULL | database/076_dte_retry_requests.sql | 30 | condicional/candidato |
| CREATE | COLUMN | evidence | MEDIUMTEXT; NOT NULL | database/076_dte_retry_requests.sql | 31 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/076_dte_retry_requests.sql | 32 | condicional/candidato |
| CREATE | UNIQUE | uq_retry_decision | (business_id, retry_id) | database/076_dte_retry_requests.sql | 33 | condicional/candidato |
| CREATE | UNIQUE | uq_retry_decision_request | (business_id, request_id) | database/076_dte_retry_requests.sql | 34 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/076_dte_retry_requests.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (retry_id) → dte_retry_requests(id) | database/076_dte_retry_requests.sql | 36 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/076_dte_retry_requests.sql | 37 | condicional/candidato |
