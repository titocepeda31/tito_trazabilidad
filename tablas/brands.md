# brands

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| brands | R | backend/private/origin_catalog.php | 81 |
| brands | R | backend/private/pilot_setup.php | 29 |
| brands | R | backend/private/traceability.php | 9 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)

## Relaciones históricas de migraciones

- brands → businesses (database/007_origin_catalog.sql:25)
- brands → manufacturers (database/007_origin_catalog.sql:26)
- product_origins → brands (database/007_origin_catalog.sql:55)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/007_origin_catalog.sql | 17 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/007_origin_catalog.sql | 17 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/007_origin_catalog.sql | 18 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(150); NOT NULL | database/007_origin_catalog.sql | 19 | condicional/candidato |
| CREATE | COLUMN | manufacturer_id | BIGINT UNSIGNED; NULL | database/007_origin_catalog.sql | 20 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/007_origin_catalog.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_brand_name | (business_id, name) | database/007_origin_catalog.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_brand_tenant | (business_id, id) | database/007_origin_catalog.sql | 23 | condicional/candidato |
| CREATE | KEY | idx_brand_manufacturer | (business_id, manufacturer_id) | database/007_origin_catalog.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | fk_brand_business | (business_id) → businesses(id) | database/007_origin_catalog.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | fk_brand_manufacturer | (business_id, manufacturer_id) → manufacturers(business_id, id) | database/007_origin_catalog.sql | 26 | condicional/candidato |
