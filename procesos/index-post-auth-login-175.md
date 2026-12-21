# POST /auth/login

backend/public/index.php:175

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_access_state | R | backend/public/index.php | 194 |
| businesses | R | backend/public/index.php | 182 |
| businesses | R | backend/public/index.php | 192 |
| sessions | C | backend/public/index.php | 202 |
| users | R | backend/public/index.php | 182 |
| users | R | backend/public/index.php | 197 |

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
