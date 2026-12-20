# replacement_coverage_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| replacement_coverage_events | C | backend/private/replacement_warranties.php | 74 |
| replacement_coverage_events | R | backend/private/management_dashboard.php | 58 |
| replacement_coverage_events | R | backend/private/management_dashboard.php | 59 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 8 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 33 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 44 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 47 |
| replacement_coverage_events | R | backend/private/traceability.php | 39 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /warranties/replacements](../procesos/replacement_warranties-get-warranties-replacements-20.md)

## Relaciones históricas de migraciones

- replacement_coverage_events → warranty_free_exchanges (database/033_replacement_coverage_events.sql:27)

## Triggers declarados

