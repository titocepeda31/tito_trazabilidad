# access_role_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| access_role_events | C | backend/private/access_roles.php | 71 |

## Rutas candidatas


## Relaciones históricas de migraciones

- access_role_events → businesses (database/004_access_roles.sql:40)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/004_access_roles.sql | 31 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/004_access_roles.sql | 31 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 32 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 33 | condicional/candidato |
| CREATE | COLUMN | event_type | VARCHAR(40); NOT NULL | database/004_access_roles.sql | 34 | condicional/candidato |
| CREATE | COLUMN | role_id | BIGINT UNSIGNED; NULL | database/004_access_roles.sql | 35 | condicional/candidato |
| CREATE | COLUMN | target_user_id | BIGINT UNSIGNED; NULL | database/004_access_roles.sql | 36 | condicional/candidato |
| CREATE | COLUMN | details | TEXT; NOT NULL | database/004_access_roles.sql | 37 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/004_access_roles.sql | 38 | condicional/candidato |
| CREATE | KEY | idx_access_events | (business_id, id) | database/004_access_roles.sql | 39 | condicional/candidato |
| CREATE | FOREIGN | fk_access_event_business | (business_id) → businesses(id) | database/004_access_roles.sql | 40 | condicional/candidato |
