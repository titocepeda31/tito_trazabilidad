# monthly_collection_reopenings

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| monthly_collection_reopenings | C | backend/private/monthly_closures.php | 65 |
| monthly_collection_reopenings | R | backend/private/monthly_closures.php | 15 |
| monthly_collection_reopenings | R | backend/private/monthly_closures.php | 60 |

## Rutas candidatas

- [GET /reports/monthly-collections](../procesos/monthly_collections-get-reports-monthly-collections-134.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /reports/monthly-collections/reopen](../procesos/monthly_closures-post-reports-monthly-collections-reopen-53.md)

## Relaciones históricas de migraciones

- monthly_collection_reopenings → businesses (database/046_monthly_collection_closures.sql:31)
- monthly_collection_reopenings → monthly_collection_closures (database/046_monthly_collection_closures.sql:30)
- monthly_collection_reopenings → users (database/046_monthly_collection_closures.sql:32)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | closure_id | BIGINT UNSIGNED; NOT NULL | database/046_monthly_collection_closures.sql | 22 | condicional/candidato |
| CREATE | PRIMARY | primary | (closure_id) | database/046_monthly_collection_closures.sql | 22 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/046_monthly_collection_closures.sql | 23 | condicional/candidato |
| CREATE | COLUMN | reopened_by | BIGINT UNSIGNED; NOT NULL | database/046_monthly_collection_closures.sql | 24 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/046_monthly_collection_closures.sql | 25 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/046_monthly_collection_closures.sql | 26 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/046_monthly_collection_closures.sql | 27 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/046_monthly_collection_closures.sql | 28 | condicional/candidato |
| CREATE | UNIQUE | uq_monthly_reopen_request | (business_id, request_id) | database/046_monthly_collection_closures.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (closure_id) → monthly_collection_closures(id) | database/046_monthly_collection_closures.sql | 30 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/046_monthly_collection_closures.sql | 31 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reopened_by) → users(id) | database/046_monthly_collection_closures.sql | 32 | condicional/candidato |
