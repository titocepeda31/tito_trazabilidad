# access_user_branches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| access_user_branches | C | backend/private/access_roles.php | 155 |
| access_user_branches | R | backend/private/access_roles.php | 40 |
| access_user_branches | R | backend/private/access_roles.php | 100 |
| access_user_branches | R | backend/private/access_roles.php | 130 |
| access_user_branches | R | backend/private/organization.php | 80 |

## Rutas candidatas

- [GET /access/branch-inventory](../procesos/access_roles-get-access-branch-inventory-125.md)
- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [POST /auth/login](../procesos/index-post-auth-login-173.md)

## Relaciones históricas de migraciones

- access_user_branches → access_user_branch_scopes (database/005_user_branches.sql:17)
- access_user_branches → branches (database/005_user_branches.sql:18)

## Triggers declarados

