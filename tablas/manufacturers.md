# manufacturers

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| manufacturers | R | backend/private/advance_warranties.php | 63 |
| manufacturers | R | backend/private/pilot_setup.php | 28 |
| manufacturers | R | backend/private/pilot_setup.php | 34 |
| manufacturers | R | backend/private/service_cases.php | 20 |
| manufacturers | R | backend/private/service_cases.php | 112 |
| manufacturers | R | backend/private/service_cases.php | 258 |
| manufacturers | R | backend/private/traceability.php | 9 |
| manufacturers | R | backend/private/warranties.php | 25 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/held-units](../procesos/service_cases-get-service-held-units-115.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-290.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- brands → manufacturers (database/007_origin_catalog.sql:26)
- manufacturers → businesses (database/007_origin_catalog.sql:14)
- product_origins → manufacturers (database/007_origin_catalog.sql:54)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/007_origin_catalog.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/007_origin_catalog.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 5 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(150); NOT NULL | database/007_origin_catalog.sql | 6 | condicional/candidato |
| CREATE | COLUMN | country | VARCHAR(100); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 7 | condicional/candidato |
| CREATE | COLUMN | website | VARCHAR(250); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 8 | condicional/candidato |
| CREATE | COLUMN | email | VARCHAR(160); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 9 | condicional/candidato |
| CREATE | COLUMN | phone | VARCHAR(40); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 10 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 11 | condicional/candidato |
| CREATE | UNIQUE | uq_manufacturer_name | (business_id, name) | database/007_origin_catalog.sql | 12 | condicional/candidato |
| CREATE | UNIQUE | uq_manufacturer_tenant | (business_id, id) | database/007_origin_catalog.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | fk_manufacturer_business | (business_id) → businesses(id) | database/007_origin_catalog.sql | 14 | condicional/candidato |
