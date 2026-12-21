# product_tax_versions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_tax_versions | C | backend/private/dte_tax.php | 126 |
| product_tax_versions | C | backend/private/import_products.php | 129 |
| product_tax_versions | R | backend/private/dte_tax.php | 13 |
| product_tax_versions | R | backend/private/dte_tax.php | 111 |
| product_tax_versions | R | backend/private/dte_tax.php | 124 |
| product_tax_versions | R | backend/private/dte_tax.php | 129 |

## Rutas candidatas

- [GET /dte/tax/products](../procesos/dte_tax-get-dte-tax-products-107.md)
- [POST /dte/tax/products](../procesos/dte_tax-post-dte-tax-products-114.md)
- [POST /products](../procesos/index-post-products-240.md)
- [POST /products/import](../procesos/index-post-products-import-233.md)

## Relaciones históricas de migraciones

- product_tax_versions → businesses (database/037_dte_tax_reviews.sql:19)
- product_tax_versions → products (database/037_dte_tax_reviews.sql:17)
- product_tax_versions → users (database/037_dte_tax_reviews.sql:21)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/037_dte_tax_reviews.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/037_dte_tax_reviews.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/037_dte_tax_reviews.sql | 5 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/037_dte_tax_reviews.sql | 6 | condicional/candidato |
| CREATE | COLUMN | treatment | ENUM(valores omitidos); NOT NULL | database/037_dte_tax_reviews.sql | 7 | condicional/candidato |
| CREATE | COLUMN | effective_on | DATE; NOT NULL | database/037_dte_tax_reviews.sql | 8 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/037_dte_tax_reviews.sql | 9 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/037_dte_tax_reviews.sql | 10 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/037_dte_tax_reviews.sql | 11 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/037_dte_tax_reviews.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/037_dte_tax_reviews.sql | 13 | condicional/candidato |
| CREATE | UNIQUE | uq_product_tax_request | (business_id, request_id, product_id) | database/037_dte_tax_reviews.sql | 14 | condicional/candidato |
| CREATE | KEY | idx_product_tax_effective | (business_id, product_id, effective_on, id) | database/037_dte_tax_reviews.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_product_tax_product | (product_id) → products(id) | database/037_dte_tax_reviews.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_product_tax_business | (business_id) → businesses(id) | database/037_dte_tax_reviews.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | fk_product_tax_actor | (actor_id) → users(id) | database/037_dte_tax_reviews.sql | 20 | condicional/candidato |
