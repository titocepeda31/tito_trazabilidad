# serial_product_controls

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_product_controls | C | backend/private/receipts.php | 243 |
| serial_product_controls | C | backend/private/serials.php | 148 |
| serial_product_controls | R | backend/private/advance_reservations.php | 107 |
| serial_product_controls | R | backend/private/dte_dispatch_guides.php | 47 |
| serial_product_controls | R | backend/private/pilot_setup.php | 33 |
| serial_product_controls | R | backend/private/pilot_setup.php | 34 |
| serial_product_controls | R | backend/private/pilot_setup.php | 40 |
| serial_product_controls | R | backend/private/pilot_setup.php | 41 |
| serial_product_controls | R | backend/private/quotes.php | 218 |
| serial_product_controls | R | backend/private/receipt_xml.php | 179 |
| serial_product_controls | R | backend/private/reservations.php | 72 |
| serial_product_controls | R | backend/private/serial_opening.php | 8 |
| serial_product_controls | R | backend/private/serials.php | 10 |
| serial_product_controls | R | backend/private/serials.php | 134 |
| serial_product_controls | R | backend/private/warehouses.php | 536 |
| serial_product_controls | R | backend/public/index.php | 227 |

## Rutas candidatas

- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /products](../procesos/index-get-products-225.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /serials/products](../procesos/serials-get-serials-products-130.md)
- [GET /warehouses/stock](../procesos/warehouses-get-warehouses-stock-534.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /products/import](../procesos/index-post-products-import-232.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /receipts/xml/preview](../procesos/receipt_xml-post-receipts-xml-preview-171.md)
- [POST /sales](../procesos/index-post-sales-288.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-83.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /serials/opening/preview](../procesos/serial_opening-post-serials-opening-preview-25.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-480.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- serial_opening_batches → serial_product_controls (database/034_serial_opening_batches.sql:21)
- serial_product_controls → businesses (database/009_serial_units.sql:9)
- serial_product_controls → products (database/009_serial_units.sql:8)
- serial_reservation_items → serial_product_controls (database/012_serial_reservations.sql:20)
- serial_units → serial_product_controls (database/009_serial_units.sql:27)

## Triggers declarados

