# serial_reservations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_reservations | C | backend/private/advance_reservations.php | 47 |
| serial_reservations | C | backend/private/quotes.php | 536 |
| serial_reservations | C | backend/private/reservations.php | 109 |
| serial_reservations | R | backend/private/advance_dispatches.php | 93 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 44 |
| serial_reservations | R | backend/private/advance_reservations.php | 54 |
| serial_reservations | R | backend/private/advance_reservations.php | 73 |
| serial_reservations | R | backend/private/advance_reservations.php | 104 |
| serial_reservations | R | backend/private/advance_reservations.php | 159 |
| serial_reservations | R | backend/private/advance_reversals.php | 35 |
| serial_reservations | R | backend/private/client_commercial_summary.php | 36 |
| serial_reservations | R | backend/private/dashboard_operations.php | 33 |
| serial_reservations | R | backend/private/habitual_credit.php | 163 |
| serial_reservations | R | backend/private/habitual_credit.php | 166 |
| serial_reservations | R | backend/private/management_dashboard.php | 47 |
| serial_reservations | R | backend/private/management_dashboard.php | 112 |
| serial_reservations | R | backend/private/quotes.php | 108 |
| serial_reservations | R | backend/private/quotes.php | 281 |
| serial_reservations | R | backend/private/quotes.php | 302 |
| serial_reservations | R | backend/private/quotes.php | 512 |
| serial_reservations | R | backend/private/quotes.php | 522 |
| serial_reservations | R | backend/private/quotes.php | 554 |
| serial_reservations | R | backend/private/quotes.php | 578 |
| serial_reservations | R | backend/private/quotes.php | 698 |
| serial_reservations | R | backend/private/reservations.php | 53 |
| serial_reservations | R | backend/private/reservations.php | 70 |
| serial_reservations | R | backend/private/reservations.php | 101 |
| serial_reservations | R | backend/private/reservations.php | 117 |
| serial_reservations | R | backend/private/warehouses.php | 504 |
| serial_reservations | U | backend/private/advance_commercial_execution.php | 126 |
| serial_reservations | U | backend/private/advance_dispatches.php | 186 |
| serial_reservations | U | backend/private/advance_reversals.php | 218 |
| serial_reservations | U | backend/private/quotes.php | 558 |
| serial_reservations | U | backend/private/quotes.php | 583 |
| serial_reservations | U | backend/private/reservations.php | 63 |
| serial_reservations | U | backend/private/reservations.php | 124 |

## Rutas candidatas

- [GET /quotes](../procesos/quotes-get-quotes-268.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-91.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /warehouses/stock](../procesos/warehouses-get-warehouses-stock-534.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /products/import](../procesos/index-post-products-import-250.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /sales](../procesos/index-post-sales-326.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-522.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- advance_dispatches → serial_reservations (database/101_advance_dispatches.sql:31)
- advance_reversal_plans → serial_reservations (database/103_advance_reversal_plans.sql:19)
- quote_dispatches → serial_reservations (database/021_quote_partial_dispatch.sql:26)
- serial_reservation_items → serial_reservations (database/012_serial_reservations.sql:19)
- serial_reservations → businesses (database/012_serial_reservations.sql:12)
- serial_reservations → quotes (database/019_quote_reservations.sql:13)
- serial_reservations → sales (database/012_serial_reservations.sql:14)
- serial_reservations → warehouses (database/012_serial_reservations.sql:13)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/012_serial_reservations.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/012_serial_reservations.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 4 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 4 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 5 | condicional/candidato |
| CREATE | COLUMN | client_name | VARCHAR(150); NOT NULL | database/012_serial_reservations.sql | 5 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 6 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/012_serial_reservations.sql | 6 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/012_serial_reservations.sql | 6 | condicional/candidato |
| CREATE | COLUMN | status | VARCHAR(24); NOT NULL; DEFAULT declarado | database/012_serial_reservations.sql | 7 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(250); NOT NULL; DEFAULT declarado | database/012_serial_reservations.sql | 7 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NULL | database/012_serial_reservations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | closed_by | BIGINT UNSIGNED; NULL | database/012_serial_reservations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | closed_at | DATETIME; NULL | database/012_serial_reservations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | cancel_reason | VARCHAR(250); NULL | database/012_serial_reservations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/012_serial_reservations.sql | 9 | condicional/candidato |
| CREATE | UNIQUE | uq_res_request | (business_id, request_id) | database/012_serial_reservations.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_res_sale | (sale_id) | database/012_serial_reservations.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_res_tenant | (business_id, id) | database/012_serial_reservations.sql | 10 | condicional/candidato |
| CREATE | KEY | idx_res_warehouse | (business_id, warehouse_id, status, id) | database/012_serial_reservations.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | fk_res_biz | (business_id) → businesses(id) | database/012_serial_reservations.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | fk_res_warehouse | (warehouse_id) → warehouses(id) | database/012_serial_reservations.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | fk_res_sale | (sale_id) → sales(id) | database/012_serial_reservations.sql | 14 | condicional/candidato |
| ADD | COLUMN | quote_id | BIGINT UNSIGNED; NULL | database/019_quote_reservations.sql | 6 | condicional/candidato |
| CREATE | INDEX | idx_res_quote | (business_id, quote_id, id) | database/019_quote_reservations.sql | 7 | condicional/candidato |
| ADD | FOREIGN | fk_serial_reservation_quote | (quote_id) → quotes(id) | database/019_quote_reservations.sql | 12 | declarado |
| ADD | COLUMN | expires_on | DATE; NULL | database/022_reservation_expiry.sql | 4 | condicional/candidato |
| CREATE | INDEX | idx_res_expiry | (business_id, status, expires_on, id) | database/022_reservation_expiry.sql | 5 | condicional/candidato |
