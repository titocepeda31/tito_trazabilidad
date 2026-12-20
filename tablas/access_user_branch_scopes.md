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
| access_user_branch_scopes | R | backend/private/users_sales.php | 163 |

## Rutas candidatas

- [GET /access/branch-inventory](../procesos/access_roles-get-access-branch-inventory-125.md)
- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [POST /auth/login](../procesos/index-post-auth-login-173.md)

## Relaciones históricas de migraciones

- access_user_branch_scopes → access_user_roles (database/005_user_branches.sql:7)
- access_user_branch_scopes → businesses (database/005_user_branches.sql:8)
- access_user_branches → access_user_branch_scopes (database/005_user_branches.sql:17)

## Triggers declarados

