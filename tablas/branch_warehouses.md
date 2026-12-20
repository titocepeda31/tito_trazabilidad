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

