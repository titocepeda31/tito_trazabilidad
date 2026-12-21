# POST /auth/login

backend/public/index.php:174

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_access_state | R | backend/public/index.php | 193 |
| businesses | R | backend/public/index.php | 181 |
| businesses | R | backend/public/index.php | 191 |
| sessions | C | backend/public/index.php | 201 |
| users | R | backend/public/index.php | 181 |
| users | R | backend/public/index.php | 196 |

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
