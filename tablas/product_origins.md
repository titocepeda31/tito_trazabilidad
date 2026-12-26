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
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales](../procesos/index-post-sales-310.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- product_origins → brands (database/007_origin_catalog.sql:55)
- product_origins → businesses (database/007_origin_catalog.sql:53)
- product_origins → manufacturers (database/007_origin_catalog.sql:54)
- product_origins → products (database/007_origin_catalog.sql:52)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 45 | condicional/candidato |
| CREATE | PRIMARY | primary | (product_id) | database/007_origin_catalog.sql | 45 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 46 | condicional/candidato |
| CREATE | COLUMN | manufacturer_id | BIGINT UNSIGNED; NULL | database/007_origin_catalog.sql | 47 | condicional/candidato |
| CREATE | COLUMN | brand_id | BIGINT UNSIGNED; NULL | database/007_origin_catalog.sql | 48 | condicional/candidato |
| CREATE | COLUMN | model | VARCHAR(120); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 49 | condicional/candidato |
| CREATE | KEY | idx_origin_manufacturer | (business_id, manufacturer_id) | database/007_origin_catalog.sql | 50 | condicional/candidato |
| CREATE | KEY | idx_origin_brand | (business_id, brand_id) | database/007_origin_catalog.sql | 51 | condicional/candidato |
| CREATE | FOREIGN | fk_origin_product | (product_id) → products(id) | database/007_origin_catalog.sql | 52 | condicional/candidato |
| CREATE | FOREIGN | fk_origin_business | (business_id) → businesses(id) | database/007_origin_catalog.sql | 53 | condicional/candidato |
| CREATE | FOREIGN | fk_origin_manufacturer | (business_id, manufacturer_id) → manufacturers(business_id, id) | database/007_origin_catalog.sql | 54 | condicional/candidato |
| CREATE | FOREIGN | fk_origin_brand | (business_id, brand_id) → brands(business_id, id) | database/007_origin_catalog.sql | 55 | condicional/candidato |
