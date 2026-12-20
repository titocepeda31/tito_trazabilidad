# access_roles

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| access_roles | C | backend/private/access_roles.php | 111 |
| access_roles | R | backend/private/access_roles.php | 22 |
| access_roles | R | backend/private/access_roles.php | 86 |
| access_roles | R | backend/private/access_roles.php | 93 |
| access_roles | R | backend/private/pilot_setup.php | 27 |
| access_roles | U | backend/private/access_roles.php | 115 |

## Rutas candidatas

- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [POST /auth/login](../procesos/index-post-auth-login-173.md)

## Relaciones históricas de migraciones

- access_role_permissions → access_roles (database/004_access_roles.sql:20)
- access_roles → businesses (database/004_access_roles.sql:12)
- access_user_roles → access_roles (database/004_access_roles.sql:28)

## Triggers declarados

