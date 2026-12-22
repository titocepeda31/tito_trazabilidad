# dte_lab_queries

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_lab_queries | C | backend/private/dte_lab.php | 183 |
| dte_lab_queries | R | backend/private/dte_lab.php | 189 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_lab_queries → businesses (database/072_dte_lab.sql:44)
- dte_lab_queries → dte_lab_attempts (database/072_dte_lab.sql:46)
- dte_lab_queries → users (database/072_dte_lab.sql:45)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/072_dte_lab.sql | 37 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/072_dte_lab.sql | 37 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/072_dte_lab.sql | 38 | condicional/candidato |
| CREATE | COLUMN | attempt_id | BIGINT UNSIGNED; NOT NULL | database/072_dte_lab.sql | 39 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/072_dte_lab.sql | 40 | condicional/candidato |
| CREATE | COLUMN | result_json | MEDIUMTEXT; NOT NULL | database/072_dte_lab.sql | 41 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/072_dte_lab.sql | 42 | condicional/candidato |
| CREATE | KEY | idx_lab_query | (business_id, attempt_id, id) | database/072_dte_lab.sql | 43 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/072_dte_lab.sql | 44 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/072_dte_lab.sql | 45 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (attempt_id) → dte_lab_attempts(id) | database/072_dte_lab.sql | 46 | condicional/candidato |
