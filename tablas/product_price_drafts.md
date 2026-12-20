# product_price_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_price_drafts | C | backend/private/product_price_drafts.php | 100 |
| product_price_drafts | R | backend/private/product_price_drafts.php | 80 |
| product_price_drafts | R | backend/private/product_price_drafts.php | 95 |

## Rutas candidatas

- [GET /currency/product-drafts](../procesos/product_price_drafts-get-currency-product-drafts-79.md)
- [POST /currency/product-drafts](../procesos/product_price_drafts-post-currency-product-drafts-88.md)

## Relaciones históricas de migraciones

- product_price_drafts → business_uf_rates (database/039_product_price_drafts.sql:26)
- product_price_drafts → businesses (database/039_product_price_drafts.sql:24)
- product_price_drafts → products (database/039_product_price_drafts.sql:25)
- product_price_drafts → users (database/039_product_price_drafts.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/039_product_price_drafts.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/039_product_price_drafts.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/039_product_price_drafts.sql | 4 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NULL | database/039_product_price_drafts.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sku | VARCHAR(50); NULL | database/039_product_price_drafts.sql | 6 | condicional/candidato |
| CREATE | COLUMN | barcode | VARCHAR(50); NULL | database/039_product_price_drafts.sql | 7 | condicional/candidato |
| CREATE | COLUMN | product_name | VARCHAR(120); NOT NULL | database/039_product_price_drafts.sql | 8 | condicional/candidato |
| CREATE | COLUMN | price_unit | ENUM(valores omitidos); NOT NULL | database/039_product_price_drafts.sql | 9 | condicional/candidato |
| CREATE | COLUMN | source_amount | DECIMAL(15,4); NOT NULL | database/039_product_price_drafts.sql | 10 | condicional/candidato |
| CREATE | COLUMN | source_basis | ENUM(valores omitidos); NOT NULL | database/039_product_price_drafts.sql | 11 | condicional/candidato |
| CREATE | COLUMN | tax_treatment | ENUM(valores omitidos); NOT NULL | database/039_product_price_drafts.sql | 12 | condicional/candidato |
| CREATE | COLUMN | final_amount | DECIMAL(17,6); NOT NULL | database/039_product_price_drafts.sql | 13 | condicional/candidato |
| CREATE | COLUMN | uf_rate_id | BIGINT UNSIGNED; NULL | database/039_product_price_drafts.sql | 14 | condicional/candidato |
| CREATE | COLUMN | reference_date | DATE; NULL | database/039_product_price_drafts.sql | 15 | condicional/candidato |
| CREATE | COLUMN | reference_clp | BIGINT UNSIGNED; NULL | database/039_product_price_drafts.sql | 16 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/039_product_price_drafts.sql | 17 | condicional/candidato |
| CREATE | COLUMN | row_index | SMALLINT UNSIGNED; NOT NULL | database/039_product_price_drafts.sql | 18 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/039_product_price_drafts.sql | 19 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/039_product_price_drafts.sql | 20 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/039_product_price_drafts.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_price_draft_request | (business_id, request_id, row_index) | database/039_product_price_drafts.sql | 22 | condicional/candidato |
| CREATE | KEY | idx_price_draft_product | (business_id, product_id, id) | database/039_product_price_drafts.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/039_product_price_drafts.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (product_id) → products(id) | database/039_product_price_drafts.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (uf_rate_id) → business_uf_rates(id) | database/039_product_price_drafts.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/039_product_price_drafts.sql | 27 | condicional/candidato |
