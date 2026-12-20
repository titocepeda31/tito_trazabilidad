# dte_sandbox_mail

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_sandbox_mail | C | backend/private/dte_sandbox_mail.php | 74 |
| dte_sandbox_mail | R | backend/private/dte_sandbox_mail.php | 37 |
| dte_sandbox_mail | R | backend/private/dte_sandbox_mail.php | 63 |
| dte_sandbox_mail | U | backend/private/dte_sandbox_mail.php | 80 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_sandbox_mail → businesses (database/060_dte_sandbox_mail.sql:19)
- dte_sandbox_mail → dte_sandbox_attempts (database/060_dte_sandbox_mail.sql:20)
- dte_sandbox_mail → users (database/060_dte_sandbox_mail.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/060_dte_sandbox_mail.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/060_dte_sandbox_mail.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/060_dte_sandbox_mail.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/060_dte_sandbox_mail.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/060_dte_sandbox_mail.sql | 6 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/060_dte_sandbox_mail.sql | 7 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/060_dte_sandbox_mail.sql | 8 | condicional/candidato |
| CREATE | COLUMN | sender | VARCHAR(254); NOT NULL | database/060_dte_sandbox_mail.sql | 9 | condicional/candidato |
| CREATE | COLUMN | recipient | VARCHAR(254); NOT NULL | database/060_dte_sandbox_mail.sql | 10 | condicional/candidato |
| CREATE | COLUMN | pdf_sha256 | CHAR(64); NOT NULL | database/060_dte_sandbox_mail.sql | 11 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/060_dte_sandbox_mail.sql | 12 | condicional/candidato |
| CREATE | COLUMN | message_id | VARCHAR(254); NOT NULL | database/060_dte_sandbox_mail.sql | 13 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/060_dte_sandbox_mail.sql | 14 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/060_dte_sandbox_mail.sql | 15 | condicional/candidato |
| CREATE | COLUMN | finished_at | DATETIME; NULL | database/060_dte_sandbox_mail.sql | 16 | condicional/candidato |
| CREATE | UNIQUE | uq_test_mail_attempt | (business_id, attempt_id) | database/060_dte_sandbox_mail.sql | 17 | condicional/candidato |
| CREATE | UNIQUE | uq_test_mail_request | (business_id, request_id) | database/060_dte_sandbox_mail.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/060_dte_sandbox_mail.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_sandbox_attempts(id) | database/060_dte_sandbox_mail.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/060_dte_sandbox_mail.sql | 21 | condicional/candidato |
