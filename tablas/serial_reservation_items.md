# serial_reservation_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_reservation_items | C | backend/private/advance_reservations.php | 49 |
| serial_reservation_items | C | backend/private/quotes.php | 516 |
| serial_reservation_items | C | backend/private/reservations.php | 110 |
| serial_reservation_items | R | backend/private/advance_dispatches.php | 105 |
| serial_reservation_items | R | backend/private/advance_dispatches.php | 108 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 12 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 107 |
| serial_reservation_items | R | backend/private/advance_reservations.php | 159 |
| serial_reservation_items | R | backend/private/advance_reversals.php | 40 |
| serial_reservation_items | R | backend/private/advance_reversals.php | 42 |
| serial_reservation_items | R | backend/private/dashboard_operations.php | 33 |
| serial_reservation_items | R | backend/private/habitual_credit.php | 166 |
| serial_reservation_items | R | backend/private/quotes.php | 286 |
| serial_reservation_items | R | backend/private/quotes.php | 538 |
| serial_reservation_items | R | backend/private/quotes.php | 680 |
| serial_reservation_items | R | backend/private/reservations.php | 58 |
| serial_reservation_items | R | backend/private/reservations.php | 72 |
| serial_reservation_items | U | backend/private/advance_dispatches.php | 164 |
| serial_reservation_items | U | backend/private/quotes.php | 832 |
| serial_reservation_items | U | backend/private/reservations.php | 64 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /warehouses/stock](../procesos/warehouses-get-warehouses-stock-534.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /products/import](../procesos/index-post-products-import-247.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /sales](../procesos/index-post-sales-323.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-519.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)

## Relaciones históricas de migraciones

- serial_reservation_items → products (database/020_general_quote_reservations.sql:9)
- serial_reservation_items → serial_product_controls (database/012_serial_reservations.sql:20)
- serial_reservation_items → serial_reservations (database/012_serial_reservations.sql:19)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | reservation_id | BIGINT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 17 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 17 | condicional/candidato |
| CREATE | COLUMN | product_id | BIGINT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 17 | condicional/candidato |
| CREATE | COLUMN | quantity | INT UNSIGNED; NOT NULL | database/012_serial_reservations.sql | 17 | condicional/candidato |
| CREATE | PRIMARY | primary | (reservation_id, product_id) | database/012_serial_reservations.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_res_product | (business_id, product_id, reservation_id) | database/012_serial_reservations.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | fk_res_item_parent | (business_id, reservation_id) → serial_reservations(business_id, id) | database/012_serial_reservations.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | fk_res_item_control | (business_id, product_id) → serial_product_controls(business_id, product_id) | database/012_serial_reservations.sql | 20 | condicional/candidato |
| DROP | FOREIGN | fk_res_item_control |  | database/020_general_quote_reservations.sql | 6 | declarado |
| MODIFY | COLUMN | quantity | DECIMAL(14,3) UNSIGNED; NOT NULL | database/020_general_quote_reservations.sql | 7 | declarado |
| ADD | FOREIGN | fk_res_item_product | (product_id) → products(id) | database/020_general_quote_reservations.sql | 8 | declarado |
| ADD | COLUMN | dispatched_quantity | DECIMAL(14,3) UNSIGNED; NOT NULL; DEFAULT declarado | database/021_quote_partial_dispatch.sql | 6 | condicional/candidato |
