# dte_nd_queries

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nd_queries | C | backend/private/dte_nd_recovery.php | 58 |
| dte_nd_queries | R | backend/private/dte_nd_recovery.php | 27 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nd_queries → businesses (database/068_dte_nd_recovery.sql:28)
- dte_nd_queries → dte_nd_attempts (database/068_dte_nd_recovery.sql:29)
- dte_nd_queries → users (database/068_dte_nd_recovery.sql:30)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/068_dte_nd_recovery.sql | 18 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/068_dte_nd_recovery.sql | 18 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 19 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 20 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 21 | condicional/candidato |
| CREATE | COLUMN | page_number | INT UNSIGNED; NOT NULL | database/068_dte_nd_recovery.sql | 22 | condicional/candidato |
| CREATE | COLUMN | result_status | VARCHAR(32); NOT NULL | database/068_dte_nd_recovery.sql | 23 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/068_dte_nd_recovery.sql | 24 | condicional/candidato |
| CREATE | COLUMN | result_json | MEDIUMTEXT; NOT NULL | database/068_dte_nd_recovery.sql | 25 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/068_dte_nd_recovery.sql | 26 | condicional/candidato |
| CREATE | KEY | idx_nd_query_history | (business_id, attempt_id, id) | database/068_dte_nd_recovery.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/068_dte_nd_recovery.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_nd_attempts(id) | database/068_dte_nd_recovery.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/068_dte_nd_recovery.sql | 30 | condicional/candidato |
