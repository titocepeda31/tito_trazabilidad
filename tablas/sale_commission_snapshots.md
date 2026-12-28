# sale_commission_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sale_commission_snapshots | C | backend/private/users_sales.php | 111 |
| sale_commission_snapshots | R | backend/private/advance_commercial_execution.php | 143 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 33 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 37 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 44 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 45 |
| sale_commission_snapshots | R | backend/private/commission_monthly_report.php | 46 |

## Rutas candidatas

- [GET /commissions/monthly](../procesos/commission_monthly_report-get-commissions-monthly-51.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales](../procesos/index-post-sales-324.md)

## Relaciones históricas de migraciones

- sale_commission_snapshots → businesses (database/087_sale_commission_snapshots.sql:16)
- sale_commission_snapshots → quotes (database/087_sale_commission_snapshots.sql:19)
- sale_commission_snapshots → sales (database/087_sale_commission_snapshots.sql:17)
- sale_commission_snapshots → seller_commission_history (database/087_sale_commission_snapshots.sql:20)
- sale_commission_snapshots → users (database/087_sale_commission_snapshots.sql:18)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/087_sale_commission_snapshots.sql | 4 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/087_sale_commission_snapshots.sql | 5 | condicional/candidato |
| CREATE | COLUMN | seller_id | BIGINT UNSIGNED; NOT NULL | database/087_sale_commission_snapshots.sql | 6 | condicional/candidato |
| CREATE | COLUMN | seller_email | VARCHAR(254); NOT NULL | database/087_sale_commission_snapshots.sql | 7 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NULL | database/087_sale_commission_snapshots.sql | 8 | condicional/candidato |
| CREATE | COLUMN | rate_version_id | BIGINT UNSIGNED; NULL | database/087_sale_commission_snapshots.sql | 9 | condicional/candidato |
| CREATE | COLUMN | rate_bps | SMALLINT UNSIGNED; NULL | database/087_sale_commission_snapshots.sql | 10 | condicional/candidato |
| CREATE | COLUMN | base_total_clp | BIGINT UNSIGNED; NOT NULL | database/087_sale_commission_snapshots.sql | 11 | condicional/candidato |
| CREATE | COLUMN | commission_clp | BIGINT UNSIGNED; NULL | database/087_sale_commission_snapshots.sql | 12 | condicional/candidato |
| CREATE | COLUMN | recorded_at | DATETIME; NOT NULL; DEFAULT declarado | database/087_sale_commission_snapshots.sql | 13 | condicional/candidato |
| CREATE | PRIMARY | primary | (sale_id) | database/087_sale_commission_snapshots.sql | 14 | condicional/candidato |
| CREATE | KEY | idx_sale_commission_seller | (business_id, seller_id, recorded_at, sale_id) | database/087_sale_commission_snapshots.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_commission_business | (business_id) → businesses(id) | database/087_sale_commission_snapshots.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_commission_sale | (sale_id) → sales(id) | database/087_sale_commission_snapshots.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_commission_seller | (seller_id) → users(id) | database/087_sale_commission_snapshots.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_commission_quote | (quote_id) → quotes(id) | database/087_sale_commission_snapshots.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | fk_sale_commission_version | (rate_version_id) → seller_commission_history(id) | database/087_sale_commission_snapshots.sql | 20 | condicional/candidato |
| CREATE | CHECK | chk_sale_commission_rate | expresión omitida; consultar migración | database/087_sale_commission_snapshots.sql | 21 | condicional/candidato |
| CREATE | CHECK | chk_sale_commission_config | expresión omitida; consultar migración | database/087_sale_commission_snapshots.sql | 22 | condicional/candidato |
