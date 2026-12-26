# business_uf_rates

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_uf_rates | C | backend/private/currency_units.php | 77 |
| business_uf_rates | C | backend/private/uf_official.php | 99 |
| business_uf_rates | C | backend/private/uf_official.php | 121 |
| business_uf_rates | R | backend/private/currency_units.php | 30 |
| business_uf_rates | R | backend/private/currency_units.php | 80 |
| business_uf_rates | R | backend/private/dte.php | 35 |
| business_uf_rates | R | backend/private/import_products.php | 120 |
| business_uf_rates | R | backend/private/uf_official.php | 84 |
| business_uf_rates | R | backend/private/uf_official.php | 85 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /currency/uf](../procesos/currency_units-get-currency-uf-43.md)
- [GET /currency/uf/coverage](../procesos/currency_units-get-currency-uf-coverage-47.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /currency/operation-preview](../procesos/commercial_prices-post-currency-operation-preview-91.md)
- [POST /currency/preview](../procesos/currency_units-post-currency-preview-84.md)
- [POST /currency/product-drafts](../procesos/product_price_drafts-post-currency-product-drafts-88.md)
- [POST /currency/product-drafts/preview](../procesos/product_price_drafts-post-currency-product-drafts-preview-83.md)
- [POST /currency/uf](../procesos/currency_units-post-currency-uf-69.md)
- [POST /currency/uf/sync](../procesos/currency_units-post-currency-uf-sync-56.md)
- [POST /currency/uf/sync-range](../procesos/currency_units-post-currency-uf-sync-range-51.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /products](../procesos/index-post-products-242.md)
- [POST /products/import](../procesos/index-post-products-import-235.md)
- [POST /quotes](../procesos/quotes-post-quotes-270.md)
- [POST /quotes/commercial-preview](../procesos/quote_commercial-post-quotes-commercial-preview-90.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /sales](../procesos/index-post-sales-310.md)
- [POST /sales/commercial-preview](../procesos/direct_commercial_sales-post-sales-commercial-preview-101.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)

## Relaciones históricas de migraciones

- business_uf_rates → businesses (database/038_currency_units.sql:21)
- business_uf_rates → users (database/038_currency_units.sql:22)
- credit_uf_accounts → business_uf_rates (database/045_credit_uf_ledger.sql:18)
- credit_uf_payment_snapshots → business_uf_rates (database/045_credit_uf_ledger.sql:38)
- product_commercial_prices → business_uf_rates (database/040_product_commercial_prices.sql:25)
- product_price_drafts → business_uf_rates (database/039_product_price_drafts.sql:26)
- quote_advance_uf_snapshots → business_uf_rates (database/044_quote_advance_uf_snapshots.sql:20)
- quote_commercial_versions → business_uf_rates (database/041_quote_commercial_versions.sql:23)
- sale_commercial_snapshots → business_uf_rates (database/042_sale_commercial_snapshots.sql:25)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/038_currency_units.sql | 13 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/038_currency_units.sql | 13 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/038_currency_units.sql | 14 | condicional/candidato |
| CREATE | COLUMN | rate_on | DATE; NOT NULL | database/038_currency_units.sql | 15 | condicional/candidato |
| CREATE | COLUMN | clp_per_uf | DECIMAL(12,2); NOT NULL | database/038_currency_units.sql | 16 | condicional/candidato |
| CREATE | COLUMN | source_reference | VARCHAR(250); NOT NULL | database/038_currency_units.sql | 17 | condicional/candidato |
| CREATE | COLUMN | recorded_by | BIGINT UNSIGNED; NOT NULL | database/038_currency_units.sql | 18 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/038_currency_units.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_uf_rate | (business_id, rate_on, id) | database/038_currency_units.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/038_currency_units.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (recorded_by) → users(id) | database/038_currency_units.sql | 22 | condicional/candidato |
