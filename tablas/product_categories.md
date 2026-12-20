# product_categories

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_categories | C | backend/private/product_families.php | 64 |
| product_categories | R | backend/private/product_families.php | 21 |
| product_categories | R | backend/private/product_families.php | 33 |
| product_categories | R | backend/private/product_families.php | 35 |
| product_categories | R | backend/private/product_families.php | 71 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/product-families](../procesos/product_families-get-reports-product-families-26.md)
- [POST /reports/product-families](../procesos/product_families-post-reports-product-families-40.md)

## Relaciones históricas de migraciones

- product_categories → businesses (database/105_product_categories.sql:13)
- products → product_categories (database/105_product_categories.sql:22)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/105_product_categories.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/105_product_categories.sql | 5 | condicional/candidato |
| CREATE | COLUMN | name | VARCHAR(120); NOT NULL | database/105_product_categories.sql | 6 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/105_product_categories.sql | 7 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/105_product_categories.sql | 8 | condicional/candidato |
| CREATE | COLUMN | updated_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/105_product_categories.sql | 9 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/105_product_categories.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_product_category_scope | (business_id, id) | database/105_product_categories.sql | 11 | condicional/candidato |
| CREATE | UNIQUE | uq_product_category_name | (business_id, name) | database/105_product_categories.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | fk_product_category_business | (business_id) → businesses(id) | database/105_product_categories.sql | 13 | condicional/candidato |
