# POST /auth/login

backend/public/index.php:173

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_access_state | R | backend/public/index.php | 192 |
| businesses | R | backend/public/index.php | 180 |
| businesses | R | backend/public/index.php | 190 |
| sessions | C | backend/public/index.php | 200 |
| users | R | backend/public/index.php | 180 |
| users | R | backend/public/index.php | 195 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| access_role_permissions | R | backend/private/access_roles.php | 32 |
| access_roles | R | backend/private/access_roles.php | 22 |
| access_user_branch_scopes | R | backend/private/access_roles.php | 26 |
| access_user_branch_scopes | R | backend/private/access_roles.php | 36 |
| access_user_branches | R | backend/private/access_roles.php | 40 |
| access_user_roles | R | backend/private/access_roles.php | 22 |
| branches | R | backend/private/access_roles.php | 40 |
