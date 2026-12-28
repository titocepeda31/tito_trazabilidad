# access_user_roles

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| access_user_roles | C/U | backend/private/access_roles.php | 179 |
| access_user_roles | D | backend/private/access_roles.php | 178 |
| access_user_roles | R | backend/private/access_roles.php | 22 |
| access_user_roles | R | backend/private/access_roles.php | 93 |
| access_user_roles | R | backend/private/access_roles.php | 97 |
| access_user_roles | R | backend/private/access_roles.php | 114 |
| access_user_roles | R | backend/private/access_roles.php | 120 |
| access_user_roles | R | backend/private/access_roles.php | 149 |
| access_user_roles | R | backend/private/access_roles.php | 173 |
| access_user_roles | R | backend/private/users_sales.php | 189 |

## Rutas candidatas

- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [GET /admin/db-manager/status](../procesos/db_manager-get-admin-db-manager-status-101.md)
- [POST /auth/login](../procesos/index-post-auth-login-178.md)

## Relaciones históricas de migraciones

- access_user_branch_scopes → access_user_roles (database/005_user_branches.sql:7)
- access_user_roles → access_roles (database/004_access_roles.sql:28)
- access_user_roles → users (database/004_access_roles.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | user_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 23 | condicional/candidato |
| CREATE | PRIMARY | primary | (user_id) | database/004_access_roles.sql | 23 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 24 | condicional/candidato |
| CREATE | COLUMN | role_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 25 | condicional/candidato |
| CREATE | KEY | idx_access_assignment_role | (business_id, role_id) | database/004_access_roles.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_access_assignment_user | (user_id) → users(id) | database/004_access_roles.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | fk_access_assignment_role | (business_id, role_id) → access_roles(business_id, id) | database/004_access_roles.sql | 28 | condicional/candidato |
