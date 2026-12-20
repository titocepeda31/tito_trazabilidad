# dte_commercial_mail

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_commercial_mail | C | backend/private/dte_commercial_mail.php | 114 |
| dte_commercial_mail | R | backend/private/dte_commercial_mail.php | 55 |
| dte_commercial_mail | R | backend/private/dte_commercial_mail.php | 110 |
| dte_commercial_mail | U | backend/private/dte_commercial_mail.php | 118 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_commercial_mail → businesses (database/071_dte_commercial_mail.sql:22)
- dte_commercial_mail → sales (database/071_dte_commercial_mail.sql:23)
- dte_commercial_mail → users (database/071_dte_commercial_mail.sql:24)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/071_dte_commercial_mail.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/071_dte_commercial_mail.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/071_dte_commercial_mail.sql | 4 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/071_dte_commercial_mail.sql | 5 | condicional/candidato |
| CREATE | COLUMN | document_type | SMALLINT UNSIGNED; NOT NULL | database/071_dte_commercial_mail.sql | 6 | condicional/candidato |
| CREATE | COLUMN | issuer_rut | VARCHAR(16); NOT NULL | database/071_dte_commercial_mail.sql | 7 | condicional/candidato |
| CREATE | COLUMN | folio | BIGINT UNSIGNED; NOT NULL | database/071_dte_commercial_mail.sql | 8 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/071_dte_commercial_mail.sql | 9 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/071_dte_commercial_mail.sql | 10 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/071_dte_commercial_mail.sql | 11 | condicional/candidato |
| CREATE | COLUMN | sender | VARCHAR(254); NOT NULL | database/071_dte_commercial_mail.sql | 12 | condicional/candidato |
| CREATE | COLUMN | recipient | VARCHAR(254); NOT NULL | database/071_dte_commercial_mail.sql | 13 | condicional/candidato |
| CREATE | COLUMN | pdf_sha256 | CHAR(64); NOT NULL | database/071_dte_commercial_mail.sql | 14 | condicional/candidato |
| CREATE | COLUMN | xml_sha256 | CHAR(64); NOT NULL | database/071_dte_commercial_mail.sql | 15 | condicional/candidato |
| CREATE | COLUMN | message_id | VARCHAR(254); NOT NULL | database/071_dte_commercial_mail.sql | 16 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/071_dte_commercial_mail.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/071_dte_commercial_mail.sql | 18 | condicional/candidato |
| CREATE | COLUMN | finished_at | DATETIME; NULL | database/071_dte_commercial_mail.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_commercial_mail_dte | (business_id, issuer_rut, document_type, folio) | database/071_dte_commercial_mail.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_commercial_mail_request | (business_id, request_id) | database/071_dte_commercial_mail.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/071_dte_commercial_mail.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/071_dte_commercial_mail.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/071_dte_commercial_mail.sql | 24 | condicional/candidato |
