# sale_warranty_coverages

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_warranty_coverages | C | backend/private/advance_warranties.php | 90 |
| sale_warranty_coverages | C | backend/private/warranties.php | 27 |
| sale_warranty_coverages | R | backend/private/advance_dispatches.php | 54 |
| sale_warranty_coverages | R | backend/private/advance_warranties.php | 126 |
| sale_warranty_coverages | R | backend/private/management_dashboard.php | 56 |
| sale_warranty_coverages | R | backend/private/traceability.php | 34 |
| sale_warranty_coverages | R | backend/private/warranties.php | 58 |
| sale_warranty_coverages | R | backend/private/warranties.php | 96 |
| sale_warranty_coverages | R | backend/private/warranties.php | 109 |
| sale_warranty_coverages | R | backend/private/warranties.php | 113 |
| sale_warranty_coverages | R | backend/private/warranties.php | 160 |
| sale_warranty_coverages | R | backend/private/warranties.php | 176 |
| sale_warranty_coverages | U | backend/private/warranties.php | 167 |
| sale_warranty_coverages | U | backend/private/warranties.php | 188 |
| sale_warranty_coverages | U | backend/private/warranties.php | 192 |
| sale_warranty_coverages | U | backend/private/warranties.php | 196 |
| sale_warranty_coverages | U | backend/private/warranties.php | 198 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /warranties/coverages](../procesos/warranties-get-warranties-coverages-141.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_warranty_coverages → advance_dispatches (database/102_advance_dispatch_warranties.sql:57)
- sale_warranty_coverages → sale_items (database/027_warranty_coverages.sql:50)
- sale_warranty_coverages → sales (database/027_warranty_coverages.sql:49)
- sale_warranty_coverages → serial_units (database/027_warranty_coverages.sql:51)
- sale_warranty_coverages → unit_warranties (database/028_warranty_review_suspensions.sql:8)
- sale_warranty_coverages → warranty_policies (database/027_warranty_coverages.sql:52)
- warranty_coverage_events → sale_warranty_coverages (database/027_warranty_coverages.sql:69)
- warranty_suspensions → sale_warranty_coverages (database/028_warranty_review_suspensions.sql:25)

## Triggers declarados

