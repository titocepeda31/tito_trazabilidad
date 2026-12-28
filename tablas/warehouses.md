# warehouses

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| warehouses | C | backend/private/platform.php | 95 |
| warehouses | C | backend/private/warehouses.php | 469 |
| warehouses | R | backend/private/access_roles.php | 133 |
| warehouses | R | backend/private/advance_reversals.php | 132 |
| warehouses | R | backend/private/cash_register.php | 264 |
| warehouses | R | backend/private/cash_register.php | 315 |
| warehouses | R | backend/private/cash_register.php | 322 |
| warehouses | R | backend/private/dashboard_operations.php | 33 |
| warehouses | R | backend/private/dte_dispatch_guides.php | 40 |
| warehouses | R | backend/private/habitual_credit.php | 166 |
| warehouses | R | backend/private/habitual_credit.php | 169 |
| warehouses | R | backend/private/import_products.php | 133 |
| warehouses | R | backend/private/import_products.php | 136 |
| warehouses | R | backend/private/management_dashboard.php | 32 |
| warehouses | R | backend/private/management_dashboard.php | 43 |
| warehouses | R | backend/private/management_dashboard.php | 50 |
| warehouses | R | backend/private/organization.php | 47 |
| warehouses | R | backend/private/organization.php | 48 |
| warehouses | R | backend/private/organization.php | 96 |
| warehouses | R | backend/private/pilot_completion.php | 81 |
| warehouses | R | backend/private/pilot_completion.php | 106 |
| warehouses | R | backend/private/pilot_setup.php | 19 |
| warehouses | R | backend/private/pilot_setup.php | 20 |
| warehouses | R | backend/private/pilot_setup.php | 21 |
| warehouses | R | backend/private/pilot_setup.php | 23 |
| warehouses | R | backend/private/pilot_setup.php | 24 |
| warehouses | R | backend/private/product_labels.php | 27 |
| warehouses | R | backend/private/quotes.php | 280 |
| warehouses | R | backend/private/receipts.php | 179 |
| warehouses | R | backend/private/sales_history.php | 59 |
| warehouses | R | backend/private/sales_points.php | 42 |
| warehouses | R | backend/private/sales_points.php | 78 |
| warehouses | R | backend/private/serial_opening.php | 10 |
| warehouses | R | backend/private/serial_opening.php | 46 |
| warehouses | R | backend/private/serials.php | 30 |
| warehouses | R | backend/private/serials.php | 53 |
| warehouses | R | backend/private/serials.php | 89 |
| warehouses | R | backend/private/serials.php | 126 |
| warehouses | R | backend/private/serials.php | 156 |
| warehouses | R | backend/private/service_cases.php | 75 |
| warehouses | R | backend/private/service_cases.php | 112 |
| warehouses | R | backend/private/service_cases.php | 151 |
| warehouses | R | backend/private/service_cases.php | 174 |
| warehouses | R | backend/private/traceability.php | 9 |
| warehouses | R | backend/private/traceability.php | 69 |
| warehouses | R | backend/private/traceability.php | 88 |
| warehouses | R | backend/private/users_sales.php | 218 |
| warehouses | R | backend/private/warehouses.php | 13 |
| warehouses | R | backend/private/warehouses.php | 48 |
| warehouses | R | backend/private/warehouses.php | 103 |
| warehouses | R | backend/private/warehouses.php | 127 |
| warehouses | R | backend/private/warehouses.php | 137 |
| warehouses | R | backend/private/warehouses.php | 143 |
| warehouses | R | backend/private/warehouses.php | 193 |
| warehouses | R | backend/private/warehouses.php | 252 |
| warehouses | R | backend/private/warehouses.php | 324 |
| warehouses | R | backend/private/warehouses.php | 398 |
| warehouses | R | backend/private/warehouses.php | 415 |
| warehouses | R | backend/private/warehouses.php | 437 |
| warehouses | R | backend/private/warehouses.php | 443 |
| warehouses | R | backend/private/warehouses.php | 462 |
| warehouses | R | backend/private/warehouses.php | 465 |
| warehouses | R | backend/private/warehouses.php | 492 |
| warehouses | R | backend/private/warehouses.php | 508 |
| warehouses | R | backend/private/warehouses.php | 525 |
| warehouses | R | backend/private/warehouses.php | 527 |
| warehouses | R | backend/private/warehouses.php | 536 |
| warehouses | R | backend/private/warehouses.php | 553 |
| warehouses | R | backend/private/warehouses.php | 572 |
| warehouses | R | backend/private/warehouses.php | 577 |
| warehouses | R | backend/private/warehouses.php | 617 |
| warehouses | R | backend/public/index.php | 320 |
| warehouses | U | backend/private/warehouses.php | 509 |
| warehouses | U | backend/private/warehouses.php | 529 |

## Rutas candidatas

- [GET /access/branch-inventory](../procesos/access_roles-get-access-branch-inventory-125.md)
- [GET /account/sales-location](../procesos/warehouses-get-account-sales-location-395.md)
- [GET /account/terminal-status](../procesos/warehouses-get-account-terminal-status-247.md)
- [GET /cash/current](../procesos/cash_register-get-cash-current-242.md)
- [GET /cash/history](../procesos/cash_register-get-cash-history-258.md)
- [GET /labels/search](../procesos/product_labels-get-labels-search-18.md)
- [GET /organization](../procesos/organization-get-organization-41.md)
- [GET /pilot/setup](../procesos/pilot_setup-get-pilot-setup-8.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [GET /sales](../procesos/index-get-sales-302.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /sales/serial-available](../procesos/serials-get-sales-serial-available-110.md)
- [GET /serials/available](../procesos/serials-get-serials-available-120.md)
- [GET /serials/units](../procesos/serials-get-serials-units-152.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/free-exchange-stock](../procesos/service_cases-get-service-free-exchange-stock-171.md)
- [GET /service/free-exchanges](../procesos/service_cases-get-service-free-exchanges-165.md)
- [GET /service/held-units](../procesos/service_cases-get-service-held-units-115.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)
- [GET /warehouse-transfers](../procesos/warehouses-get-warehouse-transfers-570.md)
- [GET /warehouses](../procesos/warehouses-get-warehouses-441.md)
- [GET /warehouses/locations](../procesos/warehouses-get-warehouses-locations-435.md)
- [GET /warehouses/stock](../procesos/warehouses-get-warehouses-stock-534.md)
- [GET /warranties/replacements](../procesos/replacement_warranties-get-warranties-replacements-20.md)
- [POST /cash/drawers](../procesos/cash_register-post-cash-drawers-301.md)
- [POST /cash/fund-discrepancies](../procesos/cash_register-post-cash-fund-discrepancies-427.md)
- [POST /cash/sessions/open](../procesos/cash_register-post-cash-sessions-open-487.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /platform/businesses](../procesos/platform-post-platform-businesses-68.md)
- [POST /products/import](../procesos/index-post-products-import-249.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)
- [POST /sales](../procesos/index-post-sales-325.md)
- [POST /sales/clients](../procesos/pos_clients-post-sales-clients-24.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /serials/opening](../procesos/serial_opening-post-serials-opening-34.md)
- [POST /serials/opening/preview](../procesos/serial_opening-post-serials-opening-preview-25.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /stock/adjust](../procesos/index-post-stock-adjust-521.md)
- [POST /stock/adjust-by-location](../procesos/pilot_completion-post-stock-adjust-by-location-49.md)
- [POST /warehouse-transfers](../procesos/warehouses-post-warehouse-transfers-588.md)
- [POST /warehouses](../procesos/warehouses-post-warehouses-448.md)

## Relaciones históricas de migraciones

- advance_dispatches → warehouses (database/101_advance_dispatches.sql:33)
- branch_warehouses → warehouses (database/001_organization.sql:35)
- pos_client_requests → warehouses (database/089_pos_client_requests.sql:16)
- receipt_warehouse_snapshots → warehouses (database/010_receipt_warehouses.sql:12)
- serial_opening_batches → warehouses (database/034_serial_opening_batches.sql:23)
- serial_reservations → warehouses (database/012_serial_reservations.sql:13)
- serial_sale_reversals → warehouses (database/013_serial_returns.sql:19)
- serial_sale_units → warehouses (database/011_serial_sales.sql:24)
- serial_units → warehouses (database/009_serial_units.sql:30)
- warranty_free_exchanges → warehouses (database/031_warranty_free_exchanges.sql:33)
- warranty_hold_events → warehouses (database/032_warranty_hold_events.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
