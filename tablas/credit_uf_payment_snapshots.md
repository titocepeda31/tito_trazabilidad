# credit_uf_payment_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_uf_payment_snapshots | C | backend/private/credit_uf.php | 57 |
| credit_uf_payment_snapshots | R | backend/private/credit_uf.php | 37 |
| credit_uf_payment_snapshots | R | backend/private/credit_uf.php | 144 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /credit/uf/status](../procesos/credit_uf-get-credit-uf-status-137.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-254.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- credit_uf_payment_snapshots → business_uf_rates (database/045_credit_uf_ledger.sql:38)
- credit_uf_payment_snapshots → businesses (database/045_credit_uf_ledger.sql:37)
- credit_uf_payment_snapshots → credit_payments (database/045_credit_uf_ledger.sql:35)
- credit_uf_payment_snapshots → credit_uf_accounts (database/045_credit_uf_ledger.sql:36)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | payment_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 23 | condicional/candidato |
| CREATE | PRIMARY | primary | (payment_id) | database/045_credit_uf_ledger.sql | 23 | condicional/candidato |
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 24 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 25 | condicional/candidato |
| CREATE | COLUMN | paid_on | DATE; NOT NULL | database/045_credit_uf_ledger.sql | 26 | condicional/candidato |
| CREATE | COLUMN | uf_rate_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 27 | condicional/candidato |
| CREATE | COLUMN | clp_per_uf | DECIMAL(12,2); NOT NULL | database/045_credit_uf_ledger.sql | 28 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 29 | condicional/candidato |
| CREATE | COLUMN | before_uf | DECIMAL(23,6); NOT NULL | database/045_credit_uf_ledger.sql | 30 | condicional/candidato |
| CREATE | COLUMN | paid_uf | DECIMAL(23,6); NOT NULL | database/045_credit_uf_ledger.sql | 31 | condicional/candidato |
| CREATE | COLUMN | remaining_uf | DECIMAL(23,6); NOT NULL | database/045_credit_uf_ledger.sql | 32 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/045_credit_uf_ledger.sql | 33 | condicional/candidato |
| CREATE | KEY | idx_credit_uf_payment_account | (business_id, account_id, paid_on, payment_id) | database/045_credit_uf_ledger.sql | 34 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (payment_id) → credit_payments(id) | database/045_credit_uf_ledger.sql | 35 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_uf_accounts(account_id) | database/045_credit_uf_ledger.sql | 36 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/045_credit_uf_ledger.sql | 37 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (uf_rate_id) → business_uf_rates(id) | database/045_credit_uf_ledger.sql | 38 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/045_credit_uf_ledger.sql | 39 | condicional/candidato |
