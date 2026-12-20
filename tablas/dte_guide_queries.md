# dte_guide_queries

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_guide_queries | C | backend/private/dte_guide_recovery.php | 58 |
| dte_guide_queries | R | backend/private/dte_guide_recovery.php | 27 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_guide_queries → businesses (database/070_dte_guide_recovery.sql:28)
- dte_guide_queries → dte_guide_attempts (database/070_dte_guide_recovery.sql:29)
- dte_guide_queries → users (database/070_dte_guide_recovery.sql:30)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/070_dte_guide_recovery.sql | 18 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/070_dte_guide_recovery.sql | 18 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 19 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 20 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 21 | condicional/candidato |
| CREATE | COLUMN | page_number | INT UNSIGNED; NOT NULL | database/070_dte_guide_recovery.sql | 22 | condicional/candidato |
| CREATE | COLUMN | result_status | VARCHAR(32); NOT NULL | database/070_dte_guide_recovery.sql | 23 | condicional/candidato |
| CREATE | COLUMN | http_status | SMALLINT UNSIGNED; NULL | database/070_dte_guide_recovery.sql | 24 | condicional/candidato |
| CREATE | COLUMN | result_json | MEDIUMTEXT; NOT NULL | database/070_dte_guide_recovery.sql | 25 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/070_dte_guide_recovery.sql | 26 | condicional/candidato |
| CREATE | KEY | idx_guide_query_history | (business_id, attempt_id, id) | database/070_dte_guide_recovery.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/070_dte_guide_recovery.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_guide_attempts(id) | database/070_dte_guide_recovery.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/070_dte_guide_recovery.sql | 30 | condicional/candidato |
