# password_reset_tokens

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|

## Rutas candidatas


## Relaciones históricas de migraciones

- password_reset_tokens → businesses (database/113_password_reset_tokens.sql:20)
- password_reset_tokens → users (database/113_password_reset_tokens.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/113_password_reset_tokens.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/113_password_reset_tokens.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/113_password_reset_tokens.sql | 5 | condicional/candidato |
| CREATE | COLUMN | user_id | BIGINT UNSIGNED; NOT NULL | database/113_password_reset_tokens.sql | 6 | condicional/candidato |
| CREATE | COLUMN | token_hash | CHAR(64); NOT NULL | database/113_password_reset_tokens.sql | 7 | condicional/candidato |
| CREATE | COLUMN | credential_fingerprint | CHAR(64); NOT NULL | database/113_password_reset_tokens.sql | 8 | condicional/candidato |
| CREATE | COLUMN | email_snapshot | VARCHAR(190); NOT NULL | database/113_password_reset_tokens.sql | 9 | condicional/candidato |
| CREATE | COLUMN | delivery_box | TEXT; NULL | database/113_password_reset_tokens.sql | 10 | condicional/candidato |
| CREATE | COLUMN | delivery_status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/113_password_reset_tokens.sql | 11 | condicional/candidato |
| CREATE | COLUMN | requested_at | DATETIME; NOT NULL; DEFAULT declarado | database/113_password_reset_tokens.sql | 12 | condicional/candidato |
| CREATE | COLUMN | expires_at | DATETIME; NOT NULL | database/113_password_reset_tokens.sql | 13 | condicional/candidato |
| CREATE | COLUMN | consumed_at | DATETIME; NULL | database/113_password_reset_tokens.sql | 14 | condicional/candidato |
| CREATE | COLUMN | revoked_at | DATETIME; NULL | database/113_password_reset_tokens.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_password_reset_hash | (token_hash) | database/113_password_reset_tokens.sql | 16 | condicional/candidato |
| CREATE | KEY | idx_password_reset_user | (business_id, user_id, requested_at) | database/113_password_reset_tokens.sql | 17 | condicional/candidato |
| CREATE | KEY | idx_password_reset_expiry | (expires_at) | database/113_password_reset_tokens.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_password_reset_queue | (delivery_status, expires_at, id) | database/113_password_reset_tokens.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | fk_password_reset_business | (business_id) → businesses(id) | database/113_password_reset_tokens.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_password_reset_user | (user_id) → users(id) | database/113_password_reset_tokens.sql | 21 | condicional/candidato |
