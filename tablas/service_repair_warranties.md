# service_repair_warranties

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| service_repair_warranties | C | backend/private/service_cases.php | 58 |
| service_repair_warranties | R | backend/private/service_cases.php | 31 |
| service_repair_warranties | R | backend/private/service_cases.php | 296 |
| service_repair_warranties | R | backend/private/traceability.php | 43 |

## Rutas candidatas

- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/repair-warranties](../procesos/service_cases-get-service-repair-warranties-248.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)

## Relaciones históricas de migraciones

- service_cases → service_repair_warranties (database/029_service_repair_warranties.sql:38)
- service_repair_warranties → service_cases (database/029_service_repair_warranties.sql:28)
- service_repair_warranties → users (database/029_service_repair_warranties.sql:30)

## Triggers declarados

