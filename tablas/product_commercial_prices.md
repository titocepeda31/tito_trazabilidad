# product_commercial_prices

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| product_commercial_prices | C | backend/private/commercial_prices.php | 49 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 19 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 56 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 128 |

## Rutas candidatas

- [GET /products](../procesos/index-get-products-228.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /currency/operation-preview](../procesos/commercial_prices-post-currency-operation-preview-91.md)
- [POST /products](../procesos/index-post-products-252.md)
- [POST /products/import](../procesos/index-post-products-import-245.md)
- [POST /quotes](../procesos/quotes-post-quotes-302.md)
- [POST /quotes/commercial-preview](../procesos/quote_commercial-post-quotes-commercial-preview-90.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /sales](../procesos/index-post-sales-320.md)
- [POST /sales/commercial-preview](../procesos/direct_commercial_sales-post-sales-commercial-preview-101.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)

## Relaciones históricas de migraciones

- product_commercial_prices → business_uf_rates (database/040_product_commercial_prices.sql:25)
- product_commercial_prices → businesses (database/040_product_commercial_prices.sql:23)
- product_commercial_prices → products (database/040_product_commercial_prices.sql:24)
- product_commercial_prices → users (database/040_product_commercial_prices.sql:26)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/040_product_commercial_prices.sql | 9 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/040_product_commercial_prices.sql | 9 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/040_product_commercial_prices.sql | 10 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/040_product_commercial_prices.sql | 11 | condicional/candidato |
| CREATE | COLUMN | price_unit | ENUM(valores omitidos); NOT NULL | database/040_product_commercial_prices.sql | 12 | condicional/candidato |
| CREATE | COLUMN | source_amount | DECIMAL(15,4); NOT NULL | database/040_product_commercial_prices.sql | 13 | condicional/candidato |
| CREATE | COLUMN | source_basis | ENUM(valores omitidos); NOT NULL | database/040_product_commercial_prices.sql | 14 | condicional/candidato |
| CREATE | COLUMN | tax_treatment | ENUM(valores omitidos); NOT NULL | database/040_product_commercial_prices.sql | 15 | condicional/candidato |
| CREATE | COLUMN | final_amount | DECIMAL(17,6); NOT NULL | database/040_product_commercial_prices.sql | 16 | condicional/candidato |
| CREATE | COLUMN | reference_clp | BIGINT UNSIGNED; NOT NULL | database/040_product_commercial_prices.sql | 17 | condicional/candidato |
| CREATE | COLUMN | uf_rate_id | BIGINT UNSIGNED; NULL | database/040_product_commercial_prices.sql | 18 | condicional/candidato |
| CREATE | COLUMN | reference_date | DATE; NULL | database/040_product_commercial_prices.sql | 19 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/040_product_commercial_prices.sql | 20 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/040_product_commercial_prices.sql | 21 | condicional/candidato |
| CREATE | KEY | idx_commercial_price | (business_id, product_id, id) | database/040_product_commercial_prices.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/040_product_commercial_prices.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (product_id) → products(id) | database/040_product_commercial_prices.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (uf_rate_id) → business_uf_rates(id) | database/040_product_commercial_prices.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/040_product_commercial_prices.sql | 26 | condicional/candidato |
