# credit_adjustments

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_adjustments | C | backend/private/credit_operations.php | 316 |
| credit_adjustments | C | backend/private/credit_operations.php | 360 |
| credit_adjustments | R | backend/private/credit_operations.php | 16 |
| credit_adjustments | R | backend/private/credit_operations.php | 70 |
| credit_adjustments | R | backend/private/credit_operations.php | 138 |
| credit_adjustments | R | backend/private/credit_operations.php | 205 |
| credit_adjustments | R | backend/private/credit_operations.php | 250 |
| credit_adjustments | R | backend/private/credit_operations.php | 270 |
| credit_adjustments | R | backend/private/credit_operations.php | 300 |
| credit_adjustments | R | backend/private/credit_operations.php | 339 |
| credit_adjustments | R | backend/private/credit_operations.php | 349 |
| credit_adjustments | R | backend/private/dashboard_profit.php | 46 |
| credit_adjustments | R | backend/private/dte.php | 92 |
| credit_adjustments | R | backend/private/dte.php | 117 |
| credit_adjustments | R | backend/private/dte_credit_notes.php | 20 |
| credit_adjustments | R | backend/private/dte_credit_notes.php | 31 |
| credit_adjustments | R | backend/private/dte_debit_notes.php | 71 |
| credit_adjustments | R | backend/private/dte_dispatch_guides.php | 44 |
| credit_adjustments | R | backend/private/dte_nd_emission.php | 47 |
| credit_adjustments | R | backend/private/dte_return_credit.php | 15 |
| credit_adjustments | R | backend/private/habitual_credit.php | 79 |
| credit_adjustments | R | backend/private/habitual_credit.php | 157 |
| credit_adjustments | R | backend/private/habitual_credit.php | 172 |
| credit_adjustments | R | backend/private/sales_history.php | 24 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/adjustments](../procesos/credit_operations-get-credit-adjustments-248.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)

## Relaciones históricas de migraciones

- serial_sale_reversals → credit_adjustments (database/024_credit_serial_reversals.sql:9)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
