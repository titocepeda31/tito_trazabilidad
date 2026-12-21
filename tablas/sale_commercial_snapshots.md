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
- [POST /dte/documents](../procesos/dte-post-dte-documents-189.md)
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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/042_sale_commercial_snapshots.sql | 5 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/042_sale_commercial_snapshots.sql | 5 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/042_sale_commercial_snapshots.sql | 6 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/042_sale_commercial_snapshots.sql | 7 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/042_sale_commercial_snapshots.sql | 8 | condicional/candidato |
| CREATE | COLUMN | quote_version_id | BIGINT UNSIGNED; NOT NULL | database/042_sale_commercial_snapshots.sql | 9 | condicional/candidato |
| CREATE | COLUMN | operation_unit | ENUM(valores omitidos); NOT NULL | database/042_sale_commercial_snapshots.sql | 10 | condicional/candidato |
| CREATE | COLUMN | settlement_date | DATE; NOT NULL | database/042_sale_commercial_snapshots.sql | 11 | condicional/candidato |
| CREATE | COLUMN | uf_rate_id | BIGINT UNSIGNED; NULL | database/042_sale_commercial_snapshots.sql | 12 | condicional/candidato |
| CREATE | COLUMN | clp_per_uf | DECIMAL(12,2); NULL | database/042_sale_commercial_snapshots.sql | 13 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/042_sale_commercial_snapshots.sql | 14 | condicional/candidato |
| CREATE | COLUMN | agreed_total_uf | DECIMAL(23,6); NOT NULL | database/042_sale_commercial_snapshots.sql | 15 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | LONGTEXT; NOT NULL | database/042_sale_commercial_snapshots.sql | 16 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/042_sale_commercial_snapshots.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/042_sale_commercial_snapshots.sql | 18 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_commercial_sale | (sale_id) | database/042_sale_commercial_snapshots.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_sale_commercial_quote | (quote_id) | database/042_sale_commercial_snapshots.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/042_sale_commercial_snapshots.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/042_sale_commercial_snapshots.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (quote_id) → quotes(id) | database/042_sale_commercial_snapshots.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (quote_version_id) → quote_commercial_versions(id) | database/042_sale_commercial_snapshots.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (uf_rate_id) → business_uf_rates(id) | database/042_sale_commercial_snapshots.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/042_sale_commercial_snapshots.sql | 26 | condicional/candidato |
| MODIFY | COLUMN | quote_id | BIGINT UNSIGNED; NULL | database/043_direct_commercial_sales.sql | 5 | declarado |
| MODIFY | COLUMN | quote_version_id | BIGINT UNSIGNED; NULL | database/043_direct_commercial_sales.sql | 6 | declarado |
