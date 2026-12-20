# dte_commercial_queries

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_commercial_queries | C | backend/private/dte_commercial_recovery.php | 90 |
| dte_commercial_queries | R | backend/private/dte_commercial_recovery.php | 58 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_commercial_queries → businesses (database/063_dte_commercial_queries.sql:14)
- dte_commercial_queries → dte_commercial_attempts (database/063_dte_commercial_queries.sql:15)
- dte_commercial_queries → users (database/063_dte_commercial_queries.sql:16)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/063_dte_commercial_queries.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/063_dte_commercial_queries.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/063_dte_commercial_queries.sql | 5 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/063_dte_commercial_queries.sql | 6 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/063_dte_commercial_queries.sql | 7 | condicional/candidato |
| CREATE | COLUMN | page_number | INT UNSIGNED; NOT NULL | database/063_dte_commercial_queries.sql | 8 | condicional/candidato |
| CREATE | COLUMN | result_status | VARCHAR(32); NOT NULL | database/063_dte_commercial_queries.sql | 9 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/063_dte_commercial_queries.sql | 10 | condicional/candidato |
| CREATE | COLUMN | result_json | MEDIUMTEXT; NOT NULL | database/063_dte_commercial_queries.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/063_dte_commercial_queries.sql | 12 | condicional/candidato |
| CREATE | KEY | idx_commercial_query_history | (business_id, attempt_id, id) | database/063_dte_commercial_queries.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/063_dte_commercial_queries.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_commercial_attempts(id) | database/063_dte_commercial_queries.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/063_dte_commercial_queries.sql | 16 | condicional/candidato |
