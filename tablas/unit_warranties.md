# unit_warranties

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| unit_warranties | R | backend/private/service_cases.php | 258 |
| unit_warranties | R | backend/private/service_cases.php | 269 |
| unit_warranties | R | backend/private/service_cases.php | 283 |
| unit_warranties | R | backend/private/service_cases.php | 300 |
| unit_warranties | R | backend/private/warranties.php | 25 |

## Rutas candidatas

- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- sale_warranty_coverages → unit_warranties (database/028_warranty_review_suspensions.sql:8)
- service_cases → unit_warranties (database/026_service_cases.sql:50)
- unit_warranties → habitual_clients (database/026_service_cases.sql:21)
- unit_warranties → serial_sale_units (database/026_service_cases.sql:19)
- unit_warranties → users (database/026_service_cases.sql:23)

## Triggers declarados

