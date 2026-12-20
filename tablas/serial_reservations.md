# serial_reservations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_reservations | C | backend/private/advance_reservations.php | 47 |
| serial_reservations | C | backend/private/quotes.php | 461 |
| serial_reservations | C | backend/private/reservations.php | 109 |
| serial_reservations | R | backend/private/advance_dispatches.php | 78 |
| serial_reservations | R | backend/private/advance_reservations.php | 12 |
| serial_reservations | R | backend/private/advance_reservations.php | 44 |
| serial_reservations | R | backend/private/advance_reservations.php | 54 |
| serial_reservations | R | backend/private/advance_reservations.php | 73 |
| serial_reservations | R | backend/private/advance_reservations.php | 104 |
| serial_reservations | R | backend/private/advance_reservations.php | 159 |
| serial_reservations | R | backend/private/advance_reversals.php | 34 |
| serial_reservations | R | backend/private/client_commercial_summary.php | 36 |
| serial_reservations | R | backend/private/dashboard_operations.php | 33 |
| serial_reservations | R | backend/private/habitual_credit.php | 160 |
| serial_reservations | R | backend/private/habitual_credit.php | 163 |
| serial_reservations | R | backend/private/management_dashboard.php | 47 |
| serial_reservations | R | backend/private/management_dashboard.php | 95 |
| serial_reservations | R | backend/private/quotes.php | 96 |
| serial_reservations | R | backend/private/quotes.php | 205 |
| serial_reservations | R | backend/private/quotes.php | 227 |
| serial_reservations | R | backend/private/quotes.php | 437 |
| serial_reservations | R | backend/private/quotes.php | 447 |
| serial_reservations | R | backend/private/quotes.php | 479 |
| serial_reservations | R | backend/private/quotes.php | 503 |
| serial_reservations | R | backend/private/quotes.php | 614 |
| serial_reservations | R | backend/private/reservations.php | 53 |
| serial_reservations | R | backend/private/reservations.php | 70 |
| serial_reservations | R | backend/private/reservations.php | 101 |
| serial_reservations | R | backend/private/reservations.php | 117 |
| serial_reservations | R | backend/private/warehouses.php | 504 |
| serial_reservations | U | backend/private/advance_dispatches.php | 168 |
| serial_reservations | U | backend/private/advance_reversals.php | 218 |
| serial_reservations | U | backend/private/quotes.php | 483 |
| serial_reservations | U | backend/private/quotes.php | 508 |
| serial_reservations | U | backend/private/reservations.php | 63 |
| serial_reservations | U | backend/private/reservations.php | 124 |

## Rutas candidatas

- [GET /quotes](../procesos/quotes-get-quotes-203.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /warehouses/stock](../procesos/warehouses-get-warehouses-stock-534.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /products/import](../procesos/index-post-products-import-232.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-480.md)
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

