# product_origins

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_origins | C/U | backend/private/origin_catalog.php | 132 |
| product_origins | R | backend/private/advance_warranties.php | 63 |
| product_origins | R | backend/private/origin_catalog.php | 78 |
| product_origins | R | backend/private/origin_catalog.php | 104 |
| product_origins | R | backend/private/origin_catalog.php | 120 |
| product_origins | R | backend/private/origin_catalog.php | 131 |
| product_origins | R | backend/private/pilot_setup.php | 34 |
| product_origins | R | backend/private/service_cases.php | 20 |
| product_origins | R | backend/private/service_cases.php | 112 |
| product_origins | R | backend/private/service_cases.php | 258 |
| product_origins | R | backend/private/traceability.php | 9 |
| product_origins | R | backend/private/warranties.php | 25 |

## Rutas candidatas

- [GET /origin-catalog/products](../procesos/origin_catalog-get-origin-catalog-products-100.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/held-units](../procesos/service_cases-get-service-held-units-115.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- product_origins → brands (database/007_origin_catalog.sql:55)
- product_origins → businesses (database/007_origin_catalog.sql:53)
- product_origins → manufacturers (database/007_origin_catalog.sql:54)
- product_origins → products (database/007_origin_catalog.sql:52)

## Triggers declarados

