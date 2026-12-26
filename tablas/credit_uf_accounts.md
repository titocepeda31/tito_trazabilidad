# credit_uf_accounts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_uf_accounts | C | backend/private/credit_uf.php | 26 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 32 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 67 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 109 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 114 |
| credit_uf_accounts | R | backend/private/credit_uf.php | 141 |
| credit_uf_accounts | R | backend/private/monthly_collections.php | 30 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-214.md)
- [GET /clients/commercial](../procesos/habitual_credit-get-clients-commercial-108.md)
- [GET /credit/accounts](../procesos/habitual_credit-get-credit-accounts-251.md)
- [GET /credit/alerts](../procesos/management_dashboard-get-credit-alerts-64.md)
- [GET /credit/uf/status](../procesos/credit_uf-get-credit-uf-status-137.md)
- [GET /reports/financial-summary](../procesos/credit_operations-get-reports-financial-summary-245.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/bank-transfers/preview](../procesos/bank_transfers-post-credit-bank-transfers-preview-208.md)
- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
- [POST /reports/monthly-collections/close](../procesos/monthly_closures-post-reports-monthly-collections-close-33.md)

## Relaciones históricas de migraciones

- credit_uf_accounts → business_uf_rates (database/045_credit_uf_ledger.sql:18)
- credit_uf_accounts → businesses (database/045_credit_uf_ledger.sql:16)
- credit_uf_accounts → credit_accounts (database/045_credit_uf_ledger.sql:15)
- credit_uf_accounts → sale_commercial_snapshots (database/045_credit_uf_ledger.sql:17)
- credit_uf_accounts → users (database/045_credit_uf_ledger.sql:19)
- credit_uf_payment_snapshots → credit_uf_accounts (database/045_credit_uf_ledger.sql:36)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (account_id) | database/045_credit_uf_ledger.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 5 | condicional/candidato |
| CREATE | COLUMN | sale_snapshot_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 6 | condicional/candidato |
| CREATE | COLUMN | principal_uf | DECIMAL(23,6); NOT NULL | database/045_credit_uf_ledger.sql | 7 | condicional/candidato |
| CREATE | COLUMN | origin_date | DATE; NOT NULL | database/045_credit_uf_ledger.sql | 8 | condicional/candidato |
| CREATE | COLUMN | origin_uf_rate_id | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 9 | condicional/candidato |
| CREATE | COLUMN | origin_reference_clp | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 10 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/045_credit_uf_ledger.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/045_credit_uf_ledger.sql | 12 | condicional/candidato |
| CREATE | UNIQUE | uq_credit_uf_sale_snapshot | (sale_snapshot_id) | database/045_credit_uf_ledger.sql | 13 | condicional/candidato |
| CREATE | KEY | idx_credit_uf_business | (business_id, origin_date) | database/045_credit_uf_ledger.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_accounts(id) | database/045_credit_uf_ledger.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/045_credit_uf_ledger.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_snapshot_id) → sale_commercial_snapshots(id) | database/045_credit_uf_ledger.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (origin_uf_rate_id) → business_uf_rates(id) | database/045_credit_uf_ledger.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/045_credit_uf_ledger.sql | 19 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/045_credit_uf_ledger.sql | 20 | condicional/candidato |
