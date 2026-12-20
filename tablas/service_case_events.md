# service_case_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| service_case_events | C | backend/private/service_cases.php | 208 |
| service_case_events | C | backend/private/service_cases.php | 302 |
| service_case_events | C | backend/private/service_cases.php | 325 |
| service_case_events | R | backend/private/service_cases.php | 284 |
| service_case_events | R | backend/private/service_cases.php | 312 |
| service_case_events | R | backend/private/traceability.php | 29 |

## Rutas candidatas

- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)

## Relaciones históricas de migraciones

- service_case_events → service_cases (database/026_service_cases.sql:71)
- service_case_events → users (database/026_service_cases.sql:73)

## Triggers declarados

