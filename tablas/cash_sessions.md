# cash_sessions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_sessions | C | backend/private/cash_register.php | 583 |
| cash_sessions | R | backend/private/cash_register.php | 88 |
| cash_sessions | R | backend/private/cash_register.php | 269 |
| cash_sessions | R | backend/private/cash_register.php | 324 |
| cash_sessions | R | backend/private/cash_register.php | 357 |
| cash_sessions | R | backend/private/cash_register.php | 358 |
| cash_sessions | R | backend/private/cash_register.php | 451 |
| cash_sessions | R | backend/private/cash_register.php | 473 |
| cash_sessions | R | backend/private/cash_register.php | 516 |
| cash_sessions | R | backend/private/cash_register.php | 573 |
| cash_sessions | R | backend/private/cash_register.php | 607 |
| cash_sessions | R | backend/private/cash_register.php | 639 |
| cash_sessions | R | backend/private/cash_register.php | 676 |
| cash_sessions | R | backend/private/cash_register.php | 715 |
| cash_sessions | R | backend/private/management_dashboard.php | 75 |
| cash_sessions | R | backend/private/management_dashboard.php | 133 |
| cash_sessions | R | backend/private/sales_history.php | 14 |
| cash_sessions | R | backend/private/warehouses.php | 57 |
| cash_sessions | R | backend/private/warehouses.php | 66 |
| cash_sessions | R | backend/private/warehouses.php | 101 |
| cash_sessions | R | backend/private/warehouses.php | 123 |
| cash_sessions | R | backend/private/warehouses.php | 345 |
| cash_sessions | R | backend/private/warehouses.php | 377 |
| cash_sessions | R | backend/private/warehouses.php | 420 |
| cash_sessions | R | backend/private/warehouses.php | 500 |
| cash_sessions | U | backend/private/cash_register.php | 646 |

## Rutas candidatas

- [GET /account/sales-location](../procesos/warehouses-get-account-sales-location-395.md)
- [GET /account/terminal-status](../procesos/warehouses-get-account-terminal-status-247.md)
- [GET /cash/current](../procesos/cash_register-get-cash-current-265.md)
- [GET /cash/drawers](../procesos/cash_register-get-cash-drawers-349.md)
- [GET /cash/history](../procesos/cash_register-get-cash-history-281.md)
- [GET /reports/cashier-home](../procesos/management_dashboard-get-reports-cashier-home-65.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /sales/last-current](../procesos/index-get-sales-last-current-296.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /sales/serial-available](../procesos/serials-get-sales-serial-available-110.md)
- [POST /cash/fund-discrepancies](../procesos/cash_register-post-cash-fund-discrepancies-491.md)
- [POST /cash/policy](../procesos/cash_register-post-cash-policy-699.md)
- [POST /cash/sessions/open](../procesos/cash_register-post-cash-sessions-open-551.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales](../procesos/index-post-sales-326.md)
- [POST /sales/clients](../procesos/pos_clients-post-sales-clients-24.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)

## Relaciones históricas de migraciones

- cash_closure_rectifications → cash_sessions (database/116_cash_closure_rectifications.sql:18)
- pos_client_requests → cash_sessions (database/089_pos_client_requests.sql:17)
- quote_advance_movements → cash_sessions (database/025_quote_advances.sql:22)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | COLUMN | opening_authorized_by | BIGINT UNSIGNED; NULL | database/084_cash_fixed_opening_fund.sql | 9 | condicional/candidato |
| ADD | COLUMN | opening_authorized_at | DATETIME; NULL | database/084_cash_fixed_opening_fund.sql | 10 | condicional/candidato |
