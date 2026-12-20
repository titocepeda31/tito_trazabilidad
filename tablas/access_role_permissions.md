# access_role_permissions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| access_role_permissions | C | backend/private/access_roles.php | 118 |
| access_role_permissions | D | backend/private/access_roles.php | 116 |
| access_role_permissions | R | backend/private/access_roles.php | 32 |
| access_role_permissions | R | backend/private/access_roles.php | 94 |

## Rutas candidatas

- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [POST /auth/login](../procesos/index-post-auth-login-173.md)

## Relaciones históricas de migraciones

- access_role_permissions → access_roles (database/004_access_roles.sql:20)

## Triggers declarados

