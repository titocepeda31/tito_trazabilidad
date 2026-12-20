# dte_sandbox_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_sandbox_attempts | C | backend/private/dte_sandbox.php | 104 |
| dte_sandbox_attempts | R | backend/private/dte_lookup.php | 66 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 72 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 87 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 98 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 100 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_files.php | 13 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 67 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 77 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 86 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 93 |
| dte_sandbox_attempts | U | backend/private/dte_sandbox.php | 109 |
| dte_sandbox_attempts | U | backend/private/dte_sandbox_recovery.php | 96 |

## Rutas candidatas

- [GET /dte/sandbox/attempts](../procesos/dte_sandbox-get-dte-sandbox-attempts-75.md)
- [GET /dte/sandbox/lookup](../procesos/dte_lookup-get-dte-sandbox-lookup-63.md)
- [POST /dte/sandbox/attempts](../procesos/dte_sandbox-post-dte-sandbox-attempts-80.md)

## Relaciones históricas de migraciones

- dte_sandbox_attempts → businesses (database/050_dte_sandbox_attempts.sql:24)
- dte_sandbox_attempts → users (database/050_dte_sandbox_attempts.sql:25)
- dte_sandbox_files → dte_sandbox_attempts (database/059_dte_sandbox_files.sql:16)
- dte_sandbox_mail → dte_sandbox_attempts (database/060_dte_sandbox_mail.sql:20)
- dte_sandbox_queries → dte_sandbox_attempts (database/051_dte_sandbox_queries.sql:14)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/050_dte_sandbox_attempts.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/050_dte_sandbox_attempts.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/050_dte_sandbox_attempts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/050_dte_sandbox_attempts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/050_dte_sandbox_attempts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | idempotency_key | CHAR(36); NOT NULL | database/050_dte_sandbox_attempts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | payload_sha256 | CHAR(64); NOT NULL | database/050_dte_sandbox_attempts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | payload_json | MEDIUMTEXT; NOT NULL | database/050_dte_sandbox_attempts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | sandbox_rut | VARCHAR(16); NOT NULL | database/050_dte_sandbox_attempts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL; DEFAULT declarado | database/050_dte_sandbox_attempts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | issue_on | DATE; NOT NULL | database/050_dte_sandbox_attempts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/050_dte_sandbox_attempts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/050_dte_sandbox_attempts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | provider_token | VARCHAR(250); NULL | database/050_dte_sandbox_attempts.sql | 15 | condicional/candidato |
| CREATE | COLUMN | sandbox_folio | BIGINT UNSIGNED; NULL | database/050_dte_sandbox_attempts.sql | 16 | condicional/candidato |
| CREATE | COLUMN | provider_code | VARCHAR(30); NULL | database/050_dte_sandbox_attempts.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/050_dte_sandbox_attempts.sql | 18 | condicional/candidato |
| CREATE | COLUMN | finished_at | DATETIME; NULL | database/050_dte_sandbox_attempts.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_sandbox_request | (business_id, request_id) | database/050_dte_sandbox_attempts.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_sandbox_payload | (business_id, payload_sha256) | database/050_dte_sandbox_attempts.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_sandbox_idempotency | (idempotency_key) | database/050_dte_sandbox_attempts.sql | 22 | condicional/candidato |
| CREATE | KEY | idx_sandbox_history | (business_id, id) | database/050_dte_sandbox_attempts.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/050_dte_sandbox_attempts.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/050_dte_sandbox_attempts.sql | 25 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/050_dte_sandbox_attempts.sql | 26 | condicional/candidato |
