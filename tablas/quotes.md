# quotes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quotes | C | backend/private/quotes.php | 347 |
| quotes | R | backend/private/commercial_prices.php | 37 |
| quotes | R | backend/private/dashboard_operations.php | 27 |
| quotes | R | backend/private/dashboard_operations.php | 30 |
| quotes | R | backend/private/dashboard_operations.php | 33 |
| quotes | R | backend/private/dte_dispatch_guides.php | 40 |
| quotes | R | backend/private/habitual_credit.php | 160 |
| quotes | R | backend/private/habitual_credit.php | 163 |
| quotes | R | backend/private/habitual_credit.php | 169 |
| quotes | R | backend/private/management_dashboard.php | 93 |
| quotes | R | backend/private/management_dashboard.php | 95 |
| quotes | R | backend/private/quote_mail.php | 78 |
| quotes | R | backend/private/quote_mail.php | 126 |
| quotes | R | backend/private/quotes.php | 55 |
| quotes | R | backend/private/quotes.php | 160 |
| quotes | R | backend/private/quotes.php | 177 |
| quotes | R | backend/private/quotes.php | 184 |
| quotes | R | backend/private/quotes.php | 252 |
| quotes | R | backend/private/quotes.php | 258 |
| quotes | R | backend/private/quotes.php | 335 |
| quotes | R | backend/private/quotes.php | 385 |
| quotes | R | backend/private/users_sales.php | 96 |
| quotes | U | backend/private/quote_mail.php | 113 |
| quotes | U | backend/private/quote_mail.php | 140 |
| quotes | U | backend/private/quotes.php | 379 |
| quotes | U | backend/private/quotes.php | 433 |
| quotes | U | backend/private/quotes.php | 458 |
| quotes | U | backend/private/quotes.php | 467 |
| quotes | U | backend/private/quotes.php | 511 |
| quotes | U | backend/private/quotes.php | 534 |
| quotes | U | backend/private/quotes.php | 555 |
| quotes | U | backend/private/quotes.php | 798 |

## Rutas candidatas

- [GET /quotes](../procesos/quotes-get-quotes-239.md)
- [GET /quotes/agenda](../procesos/quotes-get-quotes-agenda-146.md)
- [GET /quotes/followups](../procesos/quotes-get-quotes-followups-171.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /products](../procesos/index-post-products-242.md)
- [POST /public/quote/preview](../procesos/quote_mail-post-public-quote-preview-122.md)
- [POST /public/quote/respond](../procesos/quote_mail-post-public-quote-respond-130.md)
- [POST /quotes](../procesos/quotes-post-quotes-295.md)
- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- credit_payments → quotes (database/025_quote_advances.sql:31)
- quote_advance_movements → quotes (database/025_quote_advances.sql:19)
- quote_advance_uf_snapshots → quotes (database/044_quote_advance_uf_snapshots.sql:18)
- quote_commercial_versions → quotes (database/041_quote_commercial_versions.sql:22)
- quote_dispatches → quotes (database/021_quote_partial_dispatch.sql:25)
- quote_events → quotes (database/018_quote_workflow.sql:21)
- quote_followups → quotes (database/023_quote_followups.sql:27)
- quote_mail_deliveries → quotes (database/106_quote_mail_response.sql:25)
- sale_commercial_snapshots → quotes (database/042_sale_commercial_snapshots.sql:23)
- sale_commission_snapshots → quotes (database/087_sale_commission_snapshots.sql:19)
- serial_reservations → quotes (database/019_quote_reservations.sql:13)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| ADD | COLUMN | client_id | BIGINT UNSIGNED; NULL | database/017_quote_clients.sql | 4 | condicional/candidato |
| ADD | COLUMN | customer_rut | VARCHAR(16); NULL | database/017_quote_clients.sql | 5 | condicional/candidato |
| ADD | COLUMN | customer_email | VARCHAR(254); NULL | database/017_quote_clients.sql | 6 | condicional/candidato |
| CREATE | INDEX | idx_quotes_commercial_client | (business_id, client_id, id) | database/017_quote_clients.sql | 7 | condicional/candidato |
| MODIFY | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/018_quote_workflow.sql | 4 | declarado |
| ADD | COLUMN | revision | INT UNSIGNED; NOT NULL; DEFAULT declarado | database/018_quote_workflow.sql | 5 | condicional/candidato |
| MODIFY | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/019_quote_reservations.sql | 4 | declarado |
| MODIFY | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/021_quote_partial_dispatch.sql | 4 | declarado |
| MODIFY | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/022_reservation_expiry.sql | 8 | declarado |
