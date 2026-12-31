# serial_units

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_units | C | backend/private/serial_opening.php | 53 |
| serial_units | C | backend/private/serials.php | 39 |
| serial_units | R | backend/private/advance_dispatches.php | 121 |
| serial_units | R | backend/private/advance_reservations.php | 110 |
| serial_units | R | backend/private/advance_reversals.php | 150 |
| serial_units | R | backend/private/customer_returns.php | 91 |
| serial_units | R | backend/private/customer_returns.php | 124 |
| serial_units | R | backend/private/dashboard_operations.php | 37 |
| serial_units | R | backend/private/dashboard_profit.php | 52 |
| serial_units | R | backend/private/habitual_credit.php | 149 |
| serial_units | R | backend/private/habitual_credit.php | 175 |
| serial_units | R | backend/private/management_dashboard.php | 45 |
| serial_units | R | backend/private/management_dashboard.php | 56 |
| serial_units | R | backend/private/pilot_setup.php | 37 |
| serial_units | R | backend/private/pilot_setup.php | 40 |
| serial_units | R | backend/private/pilot_setup.php | 41 |
| serial_units | R | backend/private/pilot_setup.php | 42 |
| serial_units | R | backend/private/product_labels.php | 27 |
| serial_units | R | backend/private/receipts.php | 70 |
| serial_units | R | backend/private/replacement_warranties.php | 8 |
| serial_units | R | backend/private/serial_opening.php | 12 |
| serial_units | R | backend/private/serial_opening.php | 15 |
| serial_units | R | backend/private/serials.php | 32 |
| serial_units | R | backend/private/serials.php | 50 |
| serial_units | R | backend/private/serials.php | 65 |
| serial_units | R | backend/private/serials.php | 80 |
| serial_units | R | backend/private/serials.php | 85 |
| serial_units | R | backend/private/serials.php | 90 |
| serial_units | R | backend/private/serials.php | 116 |
| serial_units | R | backend/private/serials.php | 126 |
| serial_units | R | backend/private/serials.php | 156 |
| serial_units | R | backend/private/serials.php | 161 |
| serial_units | R | backend/private/service_cases.php | 20 |
| serial_units | R | backend/private/service_cases.php | 31 |
| serial_units | R | backend/private/service_cases.php | 62 |
| serial_units | R | backend/private/service_cases.php | 69 |
| serial_units | R | backend/private/service_cases.php | 75 |
| serial_units | R | backend/private/service_cases.php | 81 |
| serial_units | R | backend/private/service_cases.php | 112 |
| serial_units | R | backend/private/service_cases.php | 140 |
| serial_units | R | backend/private/service_cases.php | 174 |
| serial_units | R | backend/private/service_cases.php | 192 |
| serial_units | R | backend/private/service_cases.php | 223 |
| serial_units | R | backend/private/service_cases.php | 258 |
| serial_units | R | backend/private/service_cases.php | 259 |
| serial_units | R | backend/private/service_cases.php | 279 |
| serial_units | R | backend/private/service_cases.php | 283 |
| serial_units | R | backend/private/traceability.php | 9 |
| serial_units | R | backend/private/traceability.php | 63 |
| serial_units | R | backend/private/traceability.php | 69 |
| serial_units | R | backend/private/users_sales.php | 225 |
| serial_units | R | backend/private/warehouses.php | 583 |
| serial_units | R | backend/private/warranties.php | 107 |
| serial_units | U | backend/private/serials.php | 51 |
| serial_units | U | backend/private/serials.php | 66 |
| serial_units | U | backend/private/serials.php | 91 |
| serial_units | U | backend/private/service_cases.php | 155 |
| serial_units | U | backend/private/service_cases.php | 199 |
| serial_units | U | backend/private/service_cases.php | 200 |

## Rutas candidatas

- [GET /labels/search](../procesos/product_labels-get-labels-search-18.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-91.md)
- [GET /returns/search](../procesos/customer_returns-get-returns-search-85.md)
- [GET /sales/serial-available](../procesos/serials-get-sales-serial-available-110.md)
- [GET /serials/available](../procesos/serials-get-serials-available-120.md)
- [GET /serials/units](../procesos/serials-get-serials-units-152.md)
- [GET /service/cases](../procesos/service_cases-get-service-cases-275.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/free-exchange-stock](../procesos/service_cases-get-service-free-exchange-stock-171.md)
- [GET /service/free-exchanges](../procesos/service_cases-get-service-free-exchanges-165.md)
- [GET /service/held-units](../procesos/service_cases-get-service-held-units-115.md)
- [GET /service/repair-warranties](../procesos/service_cases-get-service-repair-warranties-248.md)
- [GET /service/replacement-units](../procesos/service_cases-get-service-replacement-units-220.md)
- [GET /service/replacements](../procesos/service_cases-get-service-replacements-213.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)
- [GET /warranties/coverages](../procesos/warranties-get-warranties-coverages-152.md)
- [GET /warranties/replacements](../procesos/replacement_warranties-get-warranties-replacements-20.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /sales](../procesos/index-post-sales-326.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /serials/opening/preview](../procesos/serial_opening-post-serials-opening-preview-25.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)
- [POST /service/warranties](../procesos/service_cases-post-service-warranties-261.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- advance_dispatch_units → serial_units (database/101_advance_dispatches.sql:67)
- sale_warranty_coverages → serial_units (database/027_warranty_coverages.sql:51)
- serial_sale_units → serial_units (database/011_serial_sales.sql:21)
- serial_unit_events → serial_units (database/009_serial_units.sql:41)
- serial_units → goods_receipts (database/009_serial_units.sql:28)
- serial_units → goods_receipts (database/034_serial_opening_batches.sql:36)
- serial_units → serial_opening_batches (database/034_serial_opening_batches.sql:40)
- serial_units → serial_product_controls (database/009_serial_units.sql:27)
- serial_units → suppliers (database/009_serial_units.sql:29)
- serial_units → suppliers (database/034_serial_opening_batches.sql:38)
- serial_units → warehouses (database/009_serial_units.sql:30)
- service_cases → serial_units (database/031_warranty_free_exchanges.sql:43)
- warranty_free_exchanges → serial_units (database/031_warranty_free_exchanges.sql:29)
- warranty_free_exchanges → serial_units (database/031_warranty_free_exchanges.sql:31)
- warranty_hold_events → serial_units (database/032_warranty_hold_events.sql:23)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/009_serial_units.sql | 12 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/009_serial_units.sql | 12 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 13 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 14 | condicional/candidato |
| CREATE | COLUMN | serial_number | VARCHAR(120); NOT NULL | database/009_serial_units.sql | 15 | condicional/candidato |
| CREATE | COLUMN | receipt_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 16 | condicional/candidato |
| CREATE | COLUMN | supplier_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 17 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 18 | condicional/candidato |
| CREATE | COLUMN | unit_cost_clp | BIGINT UNSIGNED; NOT NULL | database/009_serial_units.sql | 19 | condicional/candidato |
| CREATE | COLUMN | received_at | DATE; NOT NULL | database/009_serial_units.sql | 20 | condicional/candidato |
| CREATE | COLUMN | status | VARCHAR(24); NOT NULL; DEFAULT declarado | database/009_serial_units.sql | 21 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/009_serial_units.sql | 22 | condicional/candidato |
| CREATE | UNIQUE | uq_serial_unit | (business_id, product_id, serial_number) | database/009_serial_units.sql | 23 | condicional/candidato |
| CREATE | KEY | idx_serial_lookup | (business_id, serial_number) | database/009_serial_units.sql | 24 | condicional/candidato |
| CREATE | KEY | idx_serial_receipt | (business_id, receipt_id) | database/009_serial_units.sql | 25 | condicional/candidato |
| CREATE | KEY | idx_serial_supplier | (business_id, supplier_id) | database/009_serial_units.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_unit_control | (business_id, product_id) → serial_product_controls(business_id, product_id) | database/009_serial_units.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_unit_receipt | (receipt_id) → goods_receipts(id) | database/009_serial_units.sql | 28 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_unit_supplier | (business_id, supplier_id) → suppliers(business_id, id) | database/009_serial_units.sql | 29 | condicional/candidato |
| CREATE | FOREIGN | fk_serial_unit_warehouse | (warehouse_id) → warehouses(id) | database/009_serial_units.sql | 30 | condicional/candidato |
| DROP | FOREIGN | fk_serial_unit_receipt |  | database/034_serial_opening_batches.sql | 27 | declarado |
| DROP | FOREIGN | fk_serial_unit_supplier |  | database/034_serial_opening_batches.sql | 28 | declarado |
| MODIFY | COLUMN | receipt_id | BIGINT UNSIGNED; NULL | database/034_serial_opening_batches.sql | 30 | declarado |
| MODIFY | COLUMN | supplier_id | BIGINT UNSIGNED; NULL | database/034_serial_opening_batches.sql | 31 | declarado |
| MODIFY | COLUMN | unit_cost_clp | BIGINT UNSIGNED; NULL | database/034_serial_opening_batches.sql | 32 | declarado |
| ADD | COLUMN | opening_id | BIGINT UNSIGNED; NULL | database/034_serial_opening_batches.sql | 33 | condicional/candidato |
| ADD | FOREIGN | fk_serial_unit_receipt | (receipt_id) → goods_receipts(id) | database/034_serial_opening_batches.sql | 35 | declarado |
| ADD | FOREIGN | fk_serial_unit_supplier | (business_id, supplier_id) → suppliers(business_id, id) | database/034_serial_opening_batches.sql | 37 | declarado |
| ADD | FOREIGN | fk_serial_unit_opening | (opening_id) → serial_opening_batches(id) | database/034_serial_opening_batches.sql | 39 | declarado |
