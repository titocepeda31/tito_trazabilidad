# credit_installment_plans

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_installment_plans | C | backend/private/credit_installments.php | 58 |
| credit_installment_plans | R | backend/private/credit_installments.php | 88 |
| credit_installment_plans | R | backend/private/credit_refund_allocations.php | 13 |
| credit_installment_plans | R | backend/private/dte.php | 80 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)

## Relaciones históricas de migraciones

- credit_installment_plans → businesses (database/091_credit_installment_plans.sql:15)
- credit_installment_plans → credit_accounts (database/091_credit_installment_plans.sql:13)
- credit_installment_plans → credit_payments (database/091_credit_installment_plans.sql:14)
- credit_installment_plans → users (database/091_credit_installment_plans.sql:16)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/091_credit_installment_plans.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (account_id) | database/091_credit_installment_plans.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/091_credit_installment_plans.sql | 5 | condicional/candidato |
| CREATE | COLUMN | initial_payment_id | BIGINT UNSIGNED; NOT NULL | database/091_credit_installment_plans.sql | 6 | condicional/candidato |
| CREATE | COLUMN | initial_payment_clp | BIGINT UNSIGNED; NOT NULL | database/091_credit_installment_plans.sql | 7 | condicional/candidato |
| CREATE | COLUMN | installments_json | TEXT; NOT NULL | database/091_credit_installment_plans.sql | 8 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/091_credit_installment_plans.sql | 9 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/091_credit_installment_plans.sql | 10 | condicional/candidato |
| CREATE | UNIQUE | uq_credit_plan_initial_payment | (initial_payment_id) | database/091_credit_installment_plans.sql | 11 | condicional/candidato |
| CREATE | KEY | idx_credit_plan_business | (business_id, account_id) | database/091_credit_installment_plans.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_accounts(id) | database/091_credit_installment_plans.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (initial_payment_id) → credit_payments(id) | database/091_credit_installment_plans.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/091_credit_installment_plans.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/091_credit_installment_plans.sql | 16 | condicional/candidato |
