# business_currency_settings

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_currency_settings | C/U | backend/private/currency_units.php | 39 |
| business_currency_settings | R | backend/private/currency_units.php | 27 |

## Rutas candidatas

- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /currency/operation-preview](../procesos/commercial_prices-post-currency-operation-preview-91.md)
- [POST /currency/product-drafts](../procesos/product_price_drafts-post-currency-product-drafts-88.md)
- [POST /currency/product-drafts/preview](../procesos/product_price_drafts-post-currency-product-drafts-preview-83.md)
- [POST /currency/settings](../procesos/currency_units-post-currency-settings-36.md)
- [POST /products](../procesos/index-post-products-241.md)
- [POST /products/import](../procesos/index-post-products-import-234.md)
- [POST /quotes](../procesos/quotes-post-quotes-249.md)
- [POST /quotes/commercial-preview](../procesos/quote_commercial-post-quotes-commercial-preview-90.md)
- [POST /sales](../procesos/index-post-sales-290.md)
- [POST /sales/commercial-preview](../procesos/direct_commercial_sales-post-sales-commercial-preview-101.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)

## Relaciones históricas de migraciones

- business_currency_settings → businesses (database/038_currency_units.sql:9)
- business_currency_settings → users (database/038_currency_units.sql:10)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/038_currency_units.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id) | database/038_currency_units.sql | 4 | condicional/candidato |
| CREATE | COLUMN | default_unit | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/038_currency_units.sql | 5 | condicional/candidato |
| CREATE | COLUMN | allow_both | TINYINT(1); NOT NULL; DEFAULT declarado | database/038_currency_units.sql | 6 | condicional/candidato |
| CREATE | COLUMN | updated_by | BIGINT UNSIGNED; NOT NULL | database/038_currency_units.sql | 7 | condicional/candidato |
| CREATE | COLUMN | updated_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/038_currency_units.sql | 8 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/038_currency_units.sql | 9 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (updated_by) → users(id) | database/038_currency_units.sql | 10 | condicional/candidato |
