# customer_returns

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| customer_returns | C | backend/private/advance_commercial_execution.php | 95 |
| customer_returns | C | backend/private/customer_returns.php | 265 |
| customer_returns | R | backend/private/advance_commercial_execution.php | 22 |
| customer_returns | R | backend/private/advance_commercial_execution.php | 73 |
| customer_returns | R | backend/private/advance_commercial_execution.php | 145 |
| customer_returns | R | backend/private/advance_refund_qa.php | 33 |
| customer_returns | R | backend/private/advance_refund_qa.php | 65 |
| customer_returns | R | backend/private/advance_refund_qa.php | 72 |
| customer_returns | R | backend/private/bank_reconciliation.php | 38 |
| customer_returns | R | backend/private/bank_reconciliation.php | 47 |
| customer_returns | R | backend/private/cash_register.php | 194 |
| customer_returns | R | backend/private/catalog_maintenance.php | 68 |
| customer_returns | R | backend/private/catalog_maintenance.php | 71 |
| customer_returns | R | backend/private/catalog_maintenance.php | 89 |
| customer_returns | R | backend/private/commission_monthly_report.php | 73 |
| customer_returns | R | backend/private/credit_operations.php | 138 |
| customer_returns | R | backend/private/credit_operations.php | 151 |
| customer_returns | R | backend/private/credit_operations.php | 195 |
| customer_returns | R | backend/private/credit_operations.php | 213 |
| customer_returns | R | backend/private/credit_operations.php | 352 |
| customer_returns | R | backend/private/customer_returns.php | 15 |
| customer_returns | R | backend/private/customer_returns.php | 122 |
| customer_returns | R | backend/private/customer_returns.php | 132 |
| customer_returns | R | backend/private/customer_returns.php | 150 |
| customer_returns | R | backend/private/customer_returns.php | 222 |
| customer_returns | R | backend/private/customer_returns.php | 237 |
| customer_returns | R | backend/private/dashboard_profit.php | 45 |
| customer_returns | R | backend/private/dte.php | 92 |
| customer_returns | R | backend/private/dte.php | 117 |
| customer_returns | R | backend/private/dte_credit_notes.php | 18 |
| customer_returns | R | backend/private/dte_credit_notes.php | 29 |
| customer_returns | R | backend/private/dte_debit_notes.php | 71 |
| customer_returns | R | backend/private/dte_dispatch_guides.php | 44 |
| customer_returns | R | backend/private/dte_nd_emission.php | 47 |
| customer_returns | R | backend/private/dte_return_credit.php | 12 |
| customer_returns | R | backend/private/dte_sale_test.php | 123 |
| customer_returns | R | backend/private/habitual_credit.php | 172 |
| customer_returns | R | backend/private/habitual_credit.php | 178 |
| customer_returns | R | backend/private/mixed_refunds.php | 11 |
| customer_returns | R | backend/private/monthly_collections.php | 99 |
| customer_returns | R | backend/private/monthly_collections.php | 100 |
| customer_returns | R | backend/private/monthly_collections.php | 124 |
| customer_returns | R | backend/private/return_authorizations.php | 62 |
| customer_returns | R | backend/private/sales_history.php | 74 |
| customer_returns | R | backend/private/service_cases.php | 69 |
| customer_returns | R | backend/private/service_cases.php | 105 |
| customer_returns | R | backend/private/service_cases.php | 223 |
| customer_returns | R | backend/private/traceability.php | 69 |
| customer_returns | U | backend/private/advance_refund_qa.php | 77 |
| customer_returns | U | backend/private/customer_returns.php | 164 |
| customer_returns | U | backend/private/mixed_refunds.php | 55 |

## Rutas candidatas

- [GET /cash/current](../procesos/cash_register-get-cash-current-265.md)
- [GET /commissions/monthly](../procesos/commission_monthly_report-get-commissions-monthly-114.md)
- [GET /reports/bank-reconciliation](../procesos/bank_reconciliation-get-reports-bank-reconciliation-117.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /returns](../procesos/customer_returns-get-returns-13.md)
- [GET /service/replacement-units](../procesos/service_cases-get-service-replacement-units-220.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /reports/bank-reconciliation/card-settlement](../procesos/bank_card_settlements-post-reports-bank-reconciliation-card-settlement-34.md)
- [POST /reports/bank-reconciliation/match](../procesos/bank_reconciliation-post-reports-bank-reconciliation-match-135.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)

## Relaciones históricas de migraciones

- return_operation_requests → customer_returns (database/109_return_authorizations.sql:54)
- sale_refund_lines → customer_returns (database/095_mixed_sale_refund_lines.sql:15)
- serial_sale_reversals → customer_returns (database/013_serial_returns.sql:18)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
