# cash_drawers

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawers | C | backend/private/cash_register.php | 303 |
| cash_drawers | C | backend/private/warehouses.php | 74 |
| cash_drawers | R | backend/private/cash_register.php | 88 |
| cash_drawers | R | backend/private/cash_register.php | 246 |
| cash_drawers | R | backend/private/cash_register.php | 323 |
| cash_drawers | R | backend/private/cash_register.php | 344 |
| cash_drawers | R | backend/private/cash_register.php | 363 |
| cash_drawers | R | backend/private/cash_register.php | 387 |
| cash_drawers | R | backend/private/cash_register.php | 416 |
| cash_drawers | R | backend/private/cash_register.php | 517 |
| cash_drawers | R | backend/private/sales_points.php | 42 |
| cash_drawers | R | backend/private/sales_points.php | 78 |
| cash_drawers | R | backend/private/warehouses.php | 61 |
| cash_drawers | R | backend/private/warehouses.php | 101 |
| cash_drawers | R | backend/private/warehouses.php | 123 |
| cash_drawers | R | backend/private/warehouses.php | 127 |
| cash_drawers | R | backend/private/warehouses.php | 502 |
| cash_drawers | U | backend/private/cash_register.php | 349 |
| cash_drawers | U | backend/private/cash_register.php | 371 |
| cash_drawers | U | backend/private/cash_register.php | 393 |
| cash_drawers | U | backend/private/warehouses.php | 70 |

## Rutas candidatas

- [GET /account/sales-location](../procesos/warehouses-get-account-sales-location-395.md)
- [GET /account/terminal-status](../procesos/warehouses-get-account-terminal-status-247.md)
- [GET /cash/current](../procesos/cash_register-get-cash-current-225.md)
- [GET /cash/history](../procesos/cash_register-get-cash-history-241.md)
- [GET /sales-points](../procesos/sales_points-get-sales-points-38.md)
- [GET /sales/reservations](../procesos/reservations-get-sales-reservations-67.md)
- [GET /sales/serial-available](../procesos/serials-get-sales-serial-available-110.md)
- [POST /cash/drawers](../procesos/cash_register-post-cash-drawers-281.md)
- [POST /cash/policy](../procesos/cash_register-post-cash-policy-506.md)
- [POST /cash/sessions/open](../procesos/cash_register-post-cash-sessions-open-398.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-289.md)
- [POST /sales/clients](../procesos/pos_clients-post-sales-clients-24.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-83.md)
- [POST /sales/discount-approve](../procesos/discount_approvals-post-sales-discount-approve-87.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)
- [POST /sales/reservations](../procesos/reservations-post-sales-reservations-88.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)

## Relaciones históricas de migraciones

- cash_drawer_fund_history → cash_drawers (database/085_cash_drawer_fund_history.sql:16)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | COLUMN | default_opening_clp | BIGINT UNSIGNED; NULL | database/084_cash_fixed_opening_fund.sql | 5 | condicional/candidato |
| ADD | COLUMN | opening_fund_set_by | BIGINT UNSIGNED; NULL | database/084_cash_fixed_opening_fund.sql | 6 | condicional/candidato |
| ADD | COLUMN | opening_fund_set_at | DATETIME; NULL | database/084_cash_fixed_opening_fund.sql | 7 | condicional/candidato |
