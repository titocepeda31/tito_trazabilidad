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
| access_user_roles | R | backend/private/users_sales.php | 160 |

## Rutas candidatas

- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [POST /auth/login](../procesos/index-post-auth-login-173.md)

## Relaciones históricas de migraciones

- access_user_branch_scopes → access_user_roles (database/005_user_branches.sql:7)
- access_user_roles → access_roles (database/004_access_roles.sql:28)
- access_user_roles → users (database/004_access_roles.sql:27)

## Triggers declarados

