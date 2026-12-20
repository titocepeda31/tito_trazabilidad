# monthly_collection_closures

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| monthly_collection_closures | C | backend/private/monthly_closures.php | 48 |
| monthly_collection_closures | R | backend/private/monthly_closures.php | 15 |
| monthly_collection_closures | R | backend/private/monthly_closures.php | 19 |
| monthly_collection_closures | R | backend/private/monthly_closures.php | 41 |

## Rutas candidatas

- [GET /reports/monthly-collections](../procesos/monthly_collections-get-reports-monthly-collections-134.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /reports/monthly-collections/reopen](../procesos/monthly_closures-post-reports-monthly-collections-reopen-53.md)

## Relaciones históricas de migraciones

- monthly_collection_closures → businesses (database/046_monthly_collection_closures.sql:17)
- monthly_collection_closures → users (database/046_monthly_collection_closures.sql:18)
- monthly_collection_reopenings → monthly_collection_closures (database/046_monthly_collection_closures.sql:30)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/046_monthly_collection_closures.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/046_monthly_collection_closures.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/046_monthly_collection_closures.sql | 5 | condicional/candidato |
| CREATE | COLUMN | period_month | CHAR(7); NOT NULL | database/046_monthly_collection_closures.sql | 6 | condicional/candidato |
| CREATE | COLUMN | revision | INT UNSIGNED; NOT NULL | database/046_monthly_collection_closures.sql | 7 | condicional/candidato |
| CREATE | COLUMN | report_json | LONGTEXT; NOT NULL | database/046_monthly_collection_closures.sql | 8 | condicional/candidato |
| CREATE | COLUMN | report_sha256 | CHAR(64); NOT NULL | database/046_monthly_collection_closures.sql | 9 | condicional/candidato |
| CREATE | COLUMN | closed_by | BIGINT UNSIGNED; NOT NULL | database/046_monthly_collection_closures.sql | 10 | condicional/candidato |
| CREATE | COLUMN | close_reason | VARCHAR(250); NOT NULL | database/046_monthly_collection_closures.sql | 11 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/046_monthly_collection_closures.sql | 12 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/046_monthly_collection_closures.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/046_monthly_collection_closures.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_monthly_collection_revision | (business_id, period_month, revision) | database/046_monthly_collection_closures.sql | 15 | condicional/candidato |
| CREATE | UNIQUE | uq_monthly_collection_request | (business_id, request_id) | database/046_monthly_collection_closures.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/046_monthly_collection_closures.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (closed_by) → users(id) | database/046_monthly_collection_closures.sql | 18 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/046_monthly_collection_closures.sql | 19 | condicional/candidato |
