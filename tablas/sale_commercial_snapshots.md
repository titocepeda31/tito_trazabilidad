# sale_commercial_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_commercial_snapshots | C | backend/private/direct_commercial_sales.php | 93 |
| sale_commercial_snapshots | C | backend/private/quote_sale_commercial.php | 67 |
| sale_commercial_snapshots | R | backend/private/credit_uf.php | 22 |
| sale_commercial_snapshots | R | backend/private/credit_uf.php | 154 |
| sale_commercial_snapshots | R | backend/private/dte.php | 25 |
| sale_commercial_snapshots | R | backend/private/habitual_credit.php | 263 |
| sale_commercial_snapshots | R | backend/private/quote_sale_commercial.php | 72 |
| sale_commercial_snapshots | R | backend/private/users_sales.php | 198 |

## Rutas candidatas

- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- credit_uf_accounts → sale_commercial_snapshots (database/045_credit_uf_ledger.sql:17)
- sale_commercial_snapshots → business_uf_rates (database/042_sale_commercial_snapshots.sql:25)
- sale_commercial_snapshots → businesses (database/042_sale_commercial_snapshots.sql:21)
- sale_commercial_snapshots → quote_commercial_versions (database/042_sale_commercial_snapshots.sql:24)
- sale_commercial_snapshots → quotes (database/042_sale_commercial_snapshots.sql:23)
- sale_commercial_snapshots → sales (database/042_sale_commercial_snapshots.sql:22)
- sale_commercial_snapshots → users (database/042_sale_commercial_snapshots.sql:26)

## Triggers declarados

