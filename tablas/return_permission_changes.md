# return_permission_changes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| return_permission_changes | C | backend/private/return_authorizations.php | 75 |
| return_permission_changes | C | backend/private/users_sales.php | 157 |

## Rutas candidatas

- [POST /users](../procesos/users_sales-post-users-125.md)

## Relaciones históricas de migraciones

- return_permission_changes → businesses (database/109_return_authorizations.sql:25)
- return_permission_changes → users (database/109_return_authorizations.sql:26)
- return_permission_changes → users (database/109_return_authorizations.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; nulabilidad no explícita; AUTO_INCREMENT | database/109_return_authorizations.sql | 18 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/109_return_authorizations.sql | 18 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 19 | condicional/candidato |
| CREATE | COLUMN | target_user_id | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 20 | condicional/candidato |
| CREATE | COLUMN | changed_by | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 21 | condicional/candidato |
| CREATE | COLUMN | before_json | TEXT; NOT NULL | database/109_return_authorizations.sql | 22 | condicional/candidato |
| CREATE | COLUMN | after_json | TEXT; NOT NULL | database/109_return_authorizations.sql | 23 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/109_return_authorizations.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (target_user_id) → users(id) | database/109_return_authorizations.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (changed_by) → users(id) | database/109_return_authorizations.sql | 27 | condicional/candidato |
