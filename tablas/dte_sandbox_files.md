# dte_sandbox_files

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_sandbox_files | C | backend/private/dte_sandbox_files.php | 98 |
| dte_sandbox_files | R | backend/private/dte_sandbox_files.php | 67 |
| dte_sandbox_files | R | backend/private/dte_sandbox_files.php | 77 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_sandbox_files → businesses (database/059_dte_sandbox_files.sql:15)
- dte_sandbox_files → dte_sandbox_attempts (database/059_dte_sandbox_files.sql:16)
- dte_sandbox_files → users (database/059_dte_sandbox_files.sql:17)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/059_dte_sandbox_files.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/059_dte_sandbox_files.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/059_dte_sandbox_files.sql | 4 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/059_dte_sandbox_files.sql | 5 | condicional/candidato |
| CREATE | COLUMN | file_kind | ENUM(valores omitidos); NOT NULL | database/059_dte_sandbox_files.sql | 6 | condicional/candidato |
| CREATE | COLUMN | content | MEDIUMBLOB; NOT NULL | database/059_dte_sandbox_files.sql | 7 | condicional/candidato |
| CREATE | COLUMN | byte_size | INT UNSIGNED; NOT NULL | database/059_dte_sandbox_files.sql | 8 | condicional/candidato |
| CREATE | COLUMN | sha256 | CHAR(64); NOT NULL | database/059_dte_sandbox_files.sql | 9 | condicional/candidato |
| CREATE | COLUMN | origin_sha256 | CHAR(64); NOT NULL | database/059_dte_sandbox_files.sql | 10 | condicional/candidato |
| CREATE | COLUMN | sandbox_folio | BIGINT UNSIGNED; NOT NULL | database/059_dte_sandbox_files.sql | 11 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/059_dte_sandbox_files.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/059_dte_sandbox_files.sql | 13 | condicional/candidato |
| CREATE | UNIQUE | uq_sandbox_file | (business_id, attempt_id, file_kind) | database/059_dte_sandbox_files.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/059_dte_sandbox_files.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_sandbox_attempts(id) | database/059_dte_sandbox_files.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/059_dte_sandbox_files.sql | 17 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/059_dte_sandbox_files.sql | 18 | condicional/candidato |
