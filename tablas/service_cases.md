# service_cases

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| service_cases | C | backend/private/service_cases.php | 301 |
| service_cases | R | backend/private/dashboard_operations.php | 37 |
| service_cases | R | backend/private/habitual_credit.php | 146 |
| service_cases | R | backend/private/management_dashboard.php | 53 |
| service_cases | R | backend/private/service_cases.php | 31 |
| service_cases | R | backend/private/service_cases.php | 126 |
| service_cases | R | backend/private/service_cases.php | 145 |
| service_cases | R | backend/private/service_cases.php | 193 |
| service_cases | R | backend/private/service_cases.php | 242 |
| service_cases | R | backend/private/service_cases.php | 279 |
| service_cases | R | backend/private/service_cases.php | 283 |
| service_cases | R | backend/private/service_cases.php | 293 |
| service_cases | R | backend/private/service_cases.php | 296 |
| service_cases | R | backend/private/service_cases.php | 299 |
| service_cases | R | backend/private/service_cases.php | 311 |
| service_cases | R | backend/private/traceability.php | 29 |
| service_cases | R | backend/private/traceability.php | 43 |
| service_cases | R | backend/private/traceability.php | 76 |
| service_cases | U | backend/private/service_cases.php | 207 |
| service_cases | U | backend/private/service_cases.php | 324 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [GET /service/cases](../procesos/service_cases-get-service-cases-275.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/repair-warranties](../procesos/service_cases-get-service-repair-warranties-248.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)

## Relaciones históricas de migraciones

- service_case_events → service_cases (database/026_service_cases.sql:71)
- service_cases → habitual_clients (database/026_service_cases.sql:48)
- service_cases → serial_sale_units (database/026_service_cases.sql:46)
- service_cases → serial_units (database/031_warranty_free_exchanges.sql:43)
- service_cases → service_repair_warranties (database/029_service_repair_warranties.sql:38)
- service_cases → unit_warranties (database/026_service_cases.sql:50)
- service_cases → users (database/026_service_cases.sql:52)
- service_repair_warranties → service_cases (database/029_service_repair_warranties.sql:28)
- warranty_free_exchanges → service_cases (database/031_warranty_free_exchanges.sql:35)
- warranty_replacements → service_cases (database/030_warranty_replacements.sql:29)

## Triggers declarados

