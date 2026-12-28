# sale_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_items | C | backend/private/habitual_credit.php | 396 |
| sale_items | C | backend/private/quotes.php | 785 |
| sale_items | C | backend/public/index.php | 443 |
| sale_items | R | backend/private/advance_commercial_execution.php | 123 |
| sale_items | R | backend/private/advance_dispatches.php | 105 |
| sale_items | R | backend/private/advance_dispatches.php | 110 |
| sale_items | R | backend/private/advance_reservations.php | 40 |
| sale_items | R | backend/private/advance_reversal_finance.php | 65 |
| sale_items | R | backend/private/advance_reversals.php | 40 |
| sale_items | R | backend/private/advance_reversals.php | 41 |
| sale_items | R | backend/private/advance_warranties.php | 63 |
| sale_items | R | backend/private/advance_warranties.php | 84 |
| sale_items | R | backend/private/catalog_maintenance.php | 73 |
| sale_items | R | backend/private/catalog_maintenance.php | 92 |
| sale_items | R | backend/private/credit_operations.php | 68 |
| sale_items | R | backend/private/credit_operations.php | 274 |
| sale_items | R | backend/private/credit_operations.php | 355 |
| sale_items | R | backend/private/customer_returns.php | 65 |
| sale_items | R | backend/private/customer_returns.php | 93 |
| sale_items | R | backend/private/customer_returns.php | 107 |
| sale_items | R | backend/private/customer_returns.php | 119 |
| sale_items | R | backend/private/customer_returns.php | 234 |
| sale_items | R | backend/private/dashboard_profit.php | 50 |
| sale_items | R | backend/private/dte.php | 130 |
| sale_items | R | backend/private/dte_dispatch_guides.php | 47 |
| sale_items | R | backend/private/dte_sale_test.php | 124 |
| sale_items | R | backend/private/habitual_credit.php | 172 |
| sale_items | R | backend/private/habitual_credit.php | 175 |
| sale_items | R | backend/private/inventory_reports.php | 68 |
| sale_items | R | backend/private/inventory_reports.php | 78 |
| sale_items | R | backend/private/inventory_reports.php | 91 |
| sale_items | R | backend/private/management_dashboard.php | 114 |
| sale_items | R | backend/private/product_families.php | 19 |
| sale_items | R | backend/private/sales_history.php | 74 |
| sale_items | R | backend/private/serial_opening.php | 13 |
| sale_items | R | backend/private/serials.php | 146 |
| sale_items | R | backend/private/users_sales.php | 223 |
| sale_items | R | backend/private/warranties.php | 25 |
| sale_items | R | backend/private/warranties.php | 107 |
| sale_items | R | backend/private/warranties.php | 171 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /returns/search](../procesos/customer_returns-get-returns-search-85.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /warranties/coverages](../procesos/warranties-get-warranties-coverages-152.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /sales](../procesos/index-post-sales-324.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /serials/opening/preview](../procesos/serial_opening-post-serials-opening-preview-25.md)

## Relaciones históricas de migraciones

- advance_dispatch_items → sale_items (database/101_advance_dispatches.sql:52)
- advance_reversal_execution_items → sale_items (database/104_advance_reversal_executions.sql:76)
- advance_warranty_terms → sale_items (database/102_advance_dispatch_warranties.sql:24)
- sale_warranty_coverages → sale_items (database/027_warranty_coverages.sql:50)
- serial_sale_units → sale_items (database/011_serial_sales.sql:23)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | UNIQUE | uq_adv104_sale_item_scope | (sale_id, id, product_id) | database/104_advance_reversal_executions.sql | 21 | condicional/candidato |
