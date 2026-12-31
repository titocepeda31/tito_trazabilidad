# credit_refunds

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_refunds | C | backend/private/credit_operations.php | 402 |
| credit_refunds | R | backend/private/advance_refund_qa.php | 68 |
| credit_refunds | R | backend/private/credit_operations.php | 21 |
| credit_refunds | R | backend/private/credit_operations.php | 152 |
| credit_refunds | R | backend/private/credit_operations.php | 208 |
| credit_refunds | R | backend/private/credit_operations.php | 272 |
| credit_refunds | R | backend/private/credit_operations.php | 390 |
| credit_refunds | R | backend/private/credit_refund_allocations.php | 20 |
| credit_refunds | R | backend/private/credit_refund_allocations.php | 23 |
| credit_refunds | R | backend/private/dte.php | 114 |
| credit_refunds | R | backend/private/habitual_credit.php | 80 |
| credit_refunds | R | backend/private/habitual_credit.php | 157 |
| credit_refunds | R | backend/private/monthly_collections.php | 123 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-81.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-99.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-91.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- credit_refund_payment_links → credit_refunds (database/097_credit_refund_payment_links.sql:10)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
