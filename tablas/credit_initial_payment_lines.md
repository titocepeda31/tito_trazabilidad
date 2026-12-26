# credit_initial_payment_lines

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_initial_payment_lines | C | backend/private/credit_mixed_initial.php | 23 |
| credit_initial_payment_lines | R | backend/private/credit_mixed_initial.php | 37 |
| credit_initial_payment_lines | R | backend/private/credit_refund_allocations.php | 23 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)

## Relaciones históricas de migraciones

- credit_initial_payment_lines → businesses (database/096_credit_initial_payment_lines.sql:12)
- credit_initial_payment_lines → credit_accounts (database/096_credit_initial_payment_lines.sql:13)
- credit_initial_payment_lines → credit_payments (database/096_credit_initial_payment_lines.sql:11)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | payment_id | BIGINT UNSIGNED; NOT NULL | database/096_credit_initial_payment_lines.sql | 5 | condicional/candidato |
| CREATE | PRIMARY | primary | (payment_id) | database/096_credit_initial_payment_lines.sql | 5 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/096_credit_initial_payment_lines.sql | 6 | condicional/candidato |
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/096_credit_initial_payment_lines.sql | 7 | condicional/candidato |
| CREATE | COLUMN | line_number | SMALLINT UNSIGNED; NOT NULL | database/096_credit_initial_payment_lines.sql | 8 | condicional/candidato |
| CREATE | COLUMN | instrument | VARCHAR(24); NOT NULL | database/096_credit_initial_payment_lines.sql | 9 | condicional/candidato |
| CREATE | UNIQUE | uq_credit_initial_line | (business_id, account_id, line_number) | database/096_credit_initial_payment_lines.sql | 10 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (payment_id) → credit_payments(id) | database/096_credit_initial_payment_lines.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/096_credit_initial_payment_lines.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_accounts(id) | database/096_credit_initial_payment_lines.sql | 13 | condicional/candidato |
