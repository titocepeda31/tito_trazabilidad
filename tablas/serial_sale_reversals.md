# serial_sale_reversals

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| serial_sale_reversals | C | backend/private/serials.php | 92 |
| serial_sale_reversals | R | backend/private/advance_reversals.php | 39 |
| serial_sale_reversals | R | backend/private/advance_reversals.php | 150 |
| serial_sale_reversals | R | backend/private/customer_returns.php | 92 |
| serial_sale_reversals | R | backend/private/customer_returns.php | 120 |
| serial_sale_reversals | R | backend/private/dashboard_profit.php | 48 |
| serial_sale_reversals | R | backend/private/habitual_credit.php | 172 |
| serial_sale_reversals | R | backend/private/management_dashboard.php | 56 |
| serial_sale_reversals | R | backend/private/serials.php | 80 |
| serial_sale_reversals | R | backend/private/serials.php | 90 |
| serial_sale_reversals | R | backend/private/service_cases.php | 62 |
| serial_sale_reversals | R | backend/private/service_cases.php | 69 |
| serial_sale_reversals | R | backend/private/service_cases.php | 105 |
| serial_sale_reversals | R | backend/private/service_cases.php | 223 |
| serial_sale_reversals | R | backend/private/traceability.php | 69 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /returns/search](../procesos/customer_returns-get-returns-search-81.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/replacement-units](../procesos/service_cases-get-service-replacement-units-220.md)
- [GET /service/replacements](../procesos/service_cases-get-service-replacements-213.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)

## Relaciones históricas de migraciones

- serial_sale_reversals → credit_adjustments (database/024_credit_serial_reversals.sql:9)
- serial_sale_reversals → customer_returns (database/013_serial_returns.sql:18)
- serial_sale_reversals → serial_sale_units (database/013_serial_returns.sql:17)
- serial_sale_reversals → warehouses (database/013_serial_returns.sql:19)

## Triggers declarados

