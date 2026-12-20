# serial_reservation_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_reservation_items | C | backend/private/advance_reservations.php | 49 |
| serial_reservation_items | C | backend/private/quotes.php | 463 |
| serial_reservation_items | C | backend/private/reservations.php | 110 |
| serial_reservation_items | R | backend/private/advance_dispatches.php | 87 |
| serial_reservation_items | R | backend/private/advance_dispatches.php | 90 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 107 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 159 |
| serial_reservation_items | R | backend/private/advance_reversals.php | 40 |
| serial_reservation_items | R | backend/private/advance_reversals.php | 42 |
| serial_reservation_items | R | backend/private/dashboard_operations.php | 33 |
| serial_reservation_items | R | backend/private/habitual_credit.php | 163 |
| serial_reservation_items | R | backend/private/quotes.php | 233 |
| serial_reservation_items | R | backend/private/quotes.php | 485 |
| serial_reservation_items | R | backend/private/quotes.php | 618 |
| serial_reservation_items | R | backend/private/reservations.php | 58 |
| serial_reservation_items | R | backend/private/reservations.php | 72 |
| serial_reservation_items | U | backend/private/advance_dispatches.php | 146 |
| serial_reservation_items | U | backend/private/quotes.php | 740 |
| serial_reservation_items | U | backend/private/reservations.php | 64 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /warehouses/stock](../procesos/warehouses-get-warehouses-stock-534.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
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

- serial_reservation_items → products (database/020_general_quote_reservations.sql:9)
- serial_reservation_items → serial_product_controls (database/012_serial_reservations.sql:20)
- serial_reservation_items → serial_reservations (database/012_serial_reservations.sql:19)

## Triggers declarados

