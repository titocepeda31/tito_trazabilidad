# warehouse_stocks

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warehouse_stocks | C | backend/private/warehouses.php | 474 |
| warehouse_stocks | R | backend/private/access_roles.php | 134 |
| warehouse_stocks | R | backend/private/advance_reservations.php | 109 |
| warehouse_stocks | R | backend/private/advance_reversals.php | 132 |
| warehouse_stocks | R | backend/private/import_products.php | 150 |
| warehouse_stocks | R | backend/private/management_dashboard.php | 33 |
| warehouse_stocks | R | backend/private/pilot_completion.php | 81 |
| warehouse_stocks | R | backend/private/pilot_completion.php | 106 |
| warehouse_stocks | R | backend/private/pilot_setup.php | 39 |
| warehouse_stocks | R | backend/private/pilot_setup.php | 41 |
| warehouse_stocks | R | backend/private/pilot_setup.php | 42 |
| warehouse_stocks | R | backend/private/reservations.php | 46 |
| warehouse_stocks | R | backend/private/reservations.php | 73 |
| warehouse_stocks | R | backend/private/serials.php | 30 |
| warehouse_stocks | R | backend/private/warehouses.php | 13 |
| warehouse_stocks | R | backend/private/warehouses.php | 193 |
| warehouse_stocks | R | backend/private/warehouses.php | 230 |
| warehouse_stocks | R | backend/private/warehouses.php | 476 |
| warehouse_stocks | R | backend/private/warehouses.php | 536 |
| warehouse_stocks | R | backend/private/warehouses.php | 553 |
| warehouse_stocks | R | backend/private/warehouses.php | 624 |
| warehouse_stocks | U | backend/private/advance_reversals.php | 240 |
| warehouse_stocks | U | backend/private/pilot_completion.php | 92 |
| warehouse_stocks | U | backend/private/warehouses.php | 217 |
| warehouse_stocks | U | backend/private/warehouses.php | 625 |

## Rutas candidatas

- [GET /access/branch-inventory](../procesos/access_roles-get-access-branch-inventory-125.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /warehouses/stock](../procesos/warehouses-get-warehouses-stock-534.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /products/import](../procesos/index-post-products-import-234.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)
- [POST /sales](../procesos/index-post-sales-290.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-486.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)
- [POST /warehouses](../procesos/warehouses-post-warehouses-448.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
