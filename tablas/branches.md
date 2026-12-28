# branches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| branches | C | backend/private/organization.php | 67 |
| branches | R | backend/private/access_roles.php | 40 |
| branches | R | backend/private/access_roles.php | 99 |
| branches | R | backend/private/access_roles.php | 131 |
| branches | R | backend/private/access_roles.php | 151 |
| branches | R | backend/private/organization.php | 46 |
| branches | R | backend/private/organization.php | 77 |
| branches | R | backend/private/organization.php | 95 |
| branches | R | backend/private/pilot_setup.php | 18 |
| branches | R | backend/private/pilot_setup.php | 21 |
| branches | R | backend/private/pilot_setup.php | 22 |
| branches | R | backend/private/pilot_setup.php | 24 |
| branches | R | backend/private/platform.php | 63 |
| branches | R | backend/private/sales_points.php | 32 |
| branches | R | backend/private/sales_points.php | 40 |
| branches | R | backend/private/sales_points.php | 41 |
| branches | R | backend/private/sales_points.php | 57 |
| branches | R | backend/private/sales_points.php | 85 |
| branches | U | backend/private/organization.php | 83 |

## Rutas candidatas

- [GET /access/branch-inventory](../procesos/access_roles-get-access-branch-inventory-125.md)
- [GET /access/roles](../procesos/access_roles-get-access-roles-91.md)
- [GET /admin/db-manager/status](../procesos/db_manager-get-admin-db-manager-status-101.md)
- [GET /organization](../procesos/organization-get-organization-41.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /platform/businesses](../procesos/platform-get-platform-businesses-60.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [POST /auth/login](../procesos/index-post-auth-login-178.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /organization/branches](../procesos/organization-post-organization-branches-63.md)
- [POST /sales](../procesos/index-post-sales-324.md)

## Relaciones históricas de migraciones

- access_user_branches → branches (database/005_user_branches.sql:18)
- branch_warehouses → branches (database/001_organization.sql:36)
- branches → businesses (database/001_organization.sql:27)
- sale_point_snapshots → branches (database/006_sales_points.sql:37)
- sales_points → branches (database/006_sales_points.sql:14)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/001_organization.sql | 16 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/001_organization.sql | 16 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/001_organization.sql | 17 | condicional/candidato |
| CREATE | COLUMN | code | VARCHAR(30); NOT NULL | database/001_organization.sql | 18 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(120); NOT NULL | database/001_organization.sql | 19 | condicional/candidato |
| CREATE | COLUMN | address | VARCHAR(200); NOT NULL; DEFAULT declarado | database/001_organization.sql | 20 | condicional/candidato |
| CREATE | COLUMN | city | VARCHAR(100); NOT NULL; DEFAULT declarado | database/001_organization.sql | 21 | condicional/candidato |
| CREATE | COLUMN | phone | VARCHAR(40); NOT NULL; DEFAULT declarado | database/001_organization.sql | 22 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/001_organization.sql | 23 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/001_organization.sql | 24 | condicional/candidato |
| CREATE | UNIQUE | uq_org_branch_code | (business_id, code) | database/001_organization.sql | 25 | condicional/candidato |
| CREATE | UNIQUE | uq_org_branch_tenant | (business_id, id) | database/001_organization.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_org_branch_business | (business_id) → businesses(id) | database/001_organization.sql | 27 | condicional/candidato |
