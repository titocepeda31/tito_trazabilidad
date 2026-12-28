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
- [GET /admin/db-manager/status](../procesos/db_manager-get-admin-db-manager-status-101.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [POST /auth/login](../procesos/index-post-auth-login-178.md)

## Relaciones históricas de migraciones

- access_role_permissions → access_roles (database/004_access_roles.sql:20)
- access_roles → businesses (database/004_access_roles.sql:12)
- access_user_roles → access_roles (database/004_access_roles.sql:28)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/004_access_roles.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/004_access_roles.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/004_access_roles.sql | 5 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(100); NOT NULL | database/004_access_roles.sql | 6 | condicional/candidato |
| CREATE | COLUMN | description | VARCHAR(250); NOT NULL; DEFAULT declarado | database/004_access_roles.sql | 7 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/004_access_roles.sql | 8 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/004_access_roles.sql | 9 | condicional/candidato |
| CREATE | UNIQUE | uq_access_role_name | (business_id, name) | database/004_access_roles.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_access_role_tenant | (business_id, id) | database/004_access_roles.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | fk_access_role_business | (business_id) → businesses(id) | database/004_access_roles.sql | 12 | condicional/candidato |
