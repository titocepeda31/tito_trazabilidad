# warranty_free_exchanges

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warranty_free_exchanges | C | backend/private/service_cases.php | 201 |
| warranty_free_exchanges | R | backend/private/advance_reversals.php | 256 |
| warranty_free_exchanges | R | backend/private/dashboard_profit.php | 47 |
| warranty_free_exchanges | R | backend/private/management_dashboard.php | 56 |
| warranty_free_exchanges | R | backend/private/replacement_warranties.php | 8 |
| warranty_free_exchanges | R | backend/private/replacement_warranties.php | 17 |
| warranty_free_exchanges | R | backend/private/replacement_warranties.php | 45 |
| warranty_free_exchanges | R | backend/private/serials.php | 85 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 19 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 75 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 81 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 101 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 185 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 196 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 258 |
| warranty_free_exchanges | R | backend/private/service_cases.php | 259 |
| warranty_free_exchanges | R | backend/private/traceability.php | 39 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/free-exchanges](../procesos/service_cases-get-service-free-exchanges-165.md)
- [GET /warranties/replacements](../procesos/replacement_warranties-get-warranties-replacements-20.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- replacement_coverage_events → warranty_free_exchanges (database/033_replacement_coverage_events.sql:27)
- warranty_free_exchanges → serial_sale_units (database/031_warranty_free_exchanges.sql:27)
- warranty_free_exchanges → serial_units (database/031_warranty_free_exchanges.sql:29)
- warranty_free_exchanges → serial_units (database/031_warranty_free_exchanges.sql:31)
- warranty_free_exchanges → service_cases (database/031_warranty_free_exchanges.sql:35)
- warranty_free_exchanges → warehouses (database/031_warranty_free_exchanges.sql:33)

## Triggers declarados

