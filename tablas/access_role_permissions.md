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
- [GET /admin/db-manager/status](../procesos/db_manager-get-admin-db-manager-status-101.md)
- [POST /auth/login](../procesos/index-post-auth-login-178.md)

## Relaciones históricas de migraciones

- access_role_permissions → access_roles (database/004_access_roles.sql:20)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 15 | condicional/candidato |
| CREATE | COLUMN | role_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 16 | condicional/candidato |
| CREATE | COLUMN | permission_code | VARCHAR(80); NOT NULL | database/004_access_roles.sql | 17 | condicional/candidato |
| CREATE | PRIMARY | primary | (role_id, permission_code) | database/004_access_roles.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_access_permissions_tenant | (business_id, role_id) | database/004_access_roles.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | fk_access_permission_role | (business_id, role_id) → access_roles(business_id, id) | database/004_access_roles.sql | 20 | condicional/candidato |
