# client_import_batches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| client_import_batches | C | backend/private/client_import.php | 70 |
| client_import_batches | R | backend/private/client_import.php | 51 |
| client_import_batches | R | backend/private/client_import.php | 58 |

## Rutas candidatas

- [GET /clients/import/batches](../procesos/client_import-get-clients-import-batches-48.md)
- [POST /clients/import](../procesos/client_import-post-clients-import-53.md)

## Relaciones históricas de migraciones

- client_import_batches → businesses (database/035_client_import_batches.sql:17)
- client_import_batches → users (database/035_client_import_batches.sql:19)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/035_client_import_batches.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/035_client_import_batches.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/035_client_import_batches.sql | 5 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/035_client_import_batches.sql | 6 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/035_client_import_batches.sql | 7 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/035_client_import_batches.sql | 8 | condicional/candidato |
| CREATE | COLUMN | total_rows | INT UNSIGNED; NOT NULL | database/035_client_import_batches.sql | 9 | condicional/candidato |
| CREATE | COLUMN | created_count | INT UNSIGNED; NOT NULL | database/035_client_import_batches.sql | 10 | condicional/candidato |
| CREATE | COLUMN | skipped_count | INT UNSIGNED; NOT NULL | database/035_client_import_batches.sql | 11 | condicional/candidato |
| CREATE | COLUMN | result_json | MEDIUMTEXT; NOT NULL | database/035_client_import_batches.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/035_client_import_batches.sql | 13 | condicional/candidato |
| CREATE | UNIQUE | uq_client_import_request | (business_id, request_id) | database/035_client_import_batches.sql | 14 | condicional/candidato |
| CREATE | KEY | idx_client_import_history | (business_id, id) | database/035_client_import_batches.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_client_import_business | (business_id) → businesses(id) | database/035_client_import_batches.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_client_import_actor | (actor_id) → users(id) | database/035_client_import_batches.sql | 18 | condicional/candidato |
