# branch_warehouses

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| branch_warehouses | C/U | backend/private/organization.php | 100 |
| branch_warehouses | D | backend/private/organization.php | 99 |
| branch_warehouses | R | backend/private/access_roles.php | 132 |
| branch_warehouses | R | backend/private/organization.php | 47 |
| branch_warehouses | R | backend/private/organization.php | 48 |
| branch_warehouses | R | backend/private/organization.php | 81 |
| branch_warehouses | R | backend/private/organization.php | 97 |
| branch_warehouses | R | backend/private/pilot_setup.php | 21 |

## Rutas candidatas

- [GET /access/branch-inventory](../procesos/access_roles-get-access-branch-inventory-125.md)
- [GET /organization](../procesos/organization-get-organization-41.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)

## Relaciones históricas de migraciones

- branch_warehouses → branches (database/001_organization.sql:36)
- branch_warehouses → warehouses (database/001_organization.sql:35)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/001_organization.sql | 31 | condicional/candidato |
| CREATE | PRIMARY | primary | (warehouse_id) | database/001_organization.sql | 31 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/001_organization.sql | 32 | condicional/candidato |
| CREATE | COLUMN | branch_id | BIGINT UNSIGNED; NOT NULL | database/001_organization.sql | 33 | condicional/candidato |
| CREATE | KEY | idx_org_branch_warehouse | (business_id, branch_id) | database/001_organization.sql | 34 | condicional/candidato |
| CREATE | FOREIGN | fk_org_bw_warehouse | (warehouse_id) → warehouses(id) | database/001_organization.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | fk_org_bw_branch | (business_id, branch_id) → branches(business_id, id) | database/001_organization.sql | 36 | condicional/candidato |
