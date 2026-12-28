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
- [GET /admin/db-manager/status](../procesos/db_manager-get-admin-db-manager-status-101.md)
- [POST /auth/login](../procesos/index-post-auth-login-178.md)

## Relaciones históricas de migraciones

- access_user_branches → access_user_branch_scopes (database/005_user_branches.sql:17)
- access_user_branches → branches (database/005_user_branches.sql:18)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | user_id | BIGINT UNSIGNED; NOT NULL | database/005_user_branches.sql | 11 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/005_user_branches.sql | 12 | condicional/candidato |
| CREATE | COLUMN | branch_id | BIGINT UNSIGNED; NOT NULL | database/005_user_branches.sql | 13 | condicional/candidato |
| CREATE | PRIMARY | primary | (user_id, branch_id) | database/005_user_branches.sql | 14 | condicional/candidato |
| CREATE | KEY | idx_access_branch_tenant | (business_id, branch_id) | database/005_user_branches.sql | 15 | condicional/candidato |
| CREATE | KEY | idx_access_branch_scope | (user_id, business_id) | database/005_user_branches.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_access_branch_scope | (user_id, business_id) → access_user_branch_scopes(user_id, business_id) | database/005_user_branches.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | fk_access_branch_org | (business_id, branch_id) → branches(business_id, id) | database/005_user_branches.sql | 18 | condicional/candidato |
