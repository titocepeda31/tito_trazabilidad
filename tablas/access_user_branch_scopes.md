# access_user_branch_scopes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| access_user_branch_scopes | C | backend/private/access_roles.php | 154 |
| access_user_branch_scopes | D | backend/private/access_roles.php | 152 |
| access_user_branch_scopes | R | backend/private/access_roles.php | 26 |
| access_user_branch_scopes | R | backend/private/access_roles.php | 36 |
| access_user_branch_scopes | R | backend/private/access_roles.php | 100 |
| access_user_branch_scopes | R | backend/private/access_roles.php | 130 |
| access_user_branch_scopes | R | backend/private/access_roles.php | 176 |
| access_user_branch_scopes | R | backend/private/users_sales.php | 192 |

## Rutas candidatas

- [GET /access/branch-inventory](../procesos/access_roles-get-access-branch-inventory-125.md)
- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [GET /admin/db-manager/status](../procesos/db_manager-get-admin-db-manager-status-101.md)
- [POST /auth/login](../procesos/index-post-auth-login-178.md)

## Relaciones históricas de migraciones

- access_user_branch_scopes → access_user_roles (database/005_user_branches.sql:7)
- access_user_branch_scopes → businesses (database/005_user_branches.sql:8)
- access_user_branches → access_user_branch_scopes (database/005_user_branches.sql:17)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | user_id | BIGINT UNSIGNED; NOT NULL | database/005_user_branches.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (user_id) | database/005_user_branches.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/005_user_branches.sql | 5 | condicional/candidato |
| CREATE | UNIQUE | uq_access_scope_tenant | (user_id, business_id) | database/005_user_branches.sql | 6 | condicional/candidato |
| CREATE | FOREIGN | fk_access_scope_assignment | (user_id) → access_user_roles(user_id) | database/005_user_branches.sql | 7 | condicional/candidato |
| CREATE | FOREIGN | fk_access_scope_business | (business_id) → businesses(id) | database/005_user_branches.sql | 8 | condicional/candidato |
