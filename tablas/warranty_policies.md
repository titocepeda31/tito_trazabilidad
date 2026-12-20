# warranty_policies

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_policies | C | backend/private/warranties.php | 137 |
| warranty_policies | R | backend/private/pilot_setup.php | 43 |
| warranty_policies | R | backend/private/warranties.php | 19 |
| warranty_policies | R | backend/private/warranties.php | 124 |
| warranty_policies | R | backend/private/warranties.php | 135 |
| warranty_policies | R | backend/private/warranties.php | 180 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /warranties/policies](../procesos/warranties-get-warranties-policies-122.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /warranties/policies](../procesos/warranties-post-warranties-policies-126.md)

## Relaciones históricas de migraciones

- advance_warranty_terms → warranty_policies (database/102_advance_dispatch_warranties.sql:25)
- sale_warranty_coverages → warranty_policies (database/027_warranty_coverages.sql:52)
- warranty_policies → products (database/027_warranty_coverages.sql:20)

## Triggers declarados

