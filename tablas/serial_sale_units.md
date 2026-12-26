# serial_sale_units

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_sale_units | C | backend/private/serials.php | 67 |
| serial_sale_units | R | backend/private/advance_reversals.php | 150 |
| serial_sale_units | R | backend/private/advance_warranties.php | 88 |
| serial_sale_units | R | backend/private/customer_returns.php | 89 |
| serial_sale_units | R | backend/private/customer_returns.php | 95 |
| serial_sale_units | R | backend/private/dashboard_profit.php | 51 |
| serial_sale_units | R | backend/private/habitual_credit.php | 175 |
| serial_sale_units | R | backend/private/management_dashboard.php | 56 |
| serial_sale_units | R | backend/private/serials.php | 80 |
| serial_sale_units | R | backend/private/serials.php | 85 |
| serial_sale_units | R | backend/private/serials.php | 90 |
| serial_sale_units | R | backend/private/serials.php | 156 |
| serial_sale_units | R | backend/private/service_cases.php | 20 |
| serial_sale_units | R | backend/private/service_cases.php | 69 |
| serial_sale_units | R | backend/private/service_cases.php | 89 |
| serial_sale_units | R | backend/private/service_cases.php | 223 |
| serial_sale_units | R | backend/private/service_cases.php | 241 |
| serial_sale_units | R | backend/private/service_cases.php | 258 |
| serial_sale_units | R | backend/private/traceability.php | 69 |
| serial_sale_units | R | backend/private/users_sales.php | 225 |
| serial_sale_units | R | backend/private/warranties.php | 25 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /returns/search](../procesos/customer_returns-get-returns-search-83.md)
- [GET /serials/units](../procesos/serials-get-serials-units-152.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/replacement-units](../procesos/service_cases-get-service-replacement-units-220.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /sales](../procesos/index-post-sales-310.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)

## Relaciones históricas de migraciones

- serial_sale_reversals → serial_sale_units (database/013_serial_returns.sql:17)
- serial_sale_units → sale_items (database/011_serial_sales.sql:23)
- serial_sale_units → serial_sale_snapshots (database/011_serial_sales.sql:22)
- serial_sale_units → serial_units (database/011_serial_sales.sql:21)
- serial_sale_units → warehouses (database/011_serial_sales.sql:24)
- service_cases → serial_sale_units (database/026_service_cases.sql:46)
- unit_warranties → serial_sale_units (database/026_service_cases.sql:19)
- warranty_free_exchanges → serial_sale_units (database/031_warranty_free_exchanges.sql:27)
- warranty_replacements → serial_sale_units (database/030_warranty_replacements.sql:25)
- warranty_replacements → serial_sale_units (database/030_warranty_replacements.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 14 | condicional/candidato |
| CREATE | PRIMARY | primary | (unit_id) | database/011_serial_sales.sql | 14 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 15 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 16 | condicional/candidato |
| CREATE | COLUMN | sale_item_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 17 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 18 | condicional/candidato |
| CREATE | COLUMN | unit_price_clp | BIGINT UNSIGNED; NOT NULL | database/011_serial_sales.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_serial_sale_units | (business_id, sale_id, sale_item_id) | database/011_serial_sales.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_sale_unit | (unit_id) → serial_units(id) | database/011_serial_sales.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_sale_snapshot | (sale_id) → serial_sale_snapshots(sale_id) | database/011_serial_sales.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_sale_item | (sale_item_id) → sale_items(id) | database/011_serial_sales.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_sale_warehouse | (warehouse_id) → warehouses(id) | database/011_serial_sales.sql | 24 | condicional/candidato |
| DROP | PRIMARY | primary |  | database/013_serial_returns.sql | 4 | declarado |
| ADD | PRIMARY | primary | (unit_id, sale_id) | database/013_serial_returns.sql | 4 | declarado |
