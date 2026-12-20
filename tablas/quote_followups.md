# quote_followups

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_followups | C | backend/private/quotes.php | 172 |
| quote_followups | R | backend/private/dashboard_operations.php | 27 |
| quote_followups | R | backend/private/habitual_credit.php | 157 |
| quote_followups | R | backend/private/management_dashboard.php | 96 |
| quote_followups | R | backend/private/quotes.php | 148 |
| quote_followups | R | backend/private/quotes.php | 167 |
| quote_followups | R | backend/private/quotes.php | 187 |
| quote_followups | U | backend/private/quotes.php | 189 |

## Rutas candidatas

- [GET /quotes/followups](../procesos/quotes-get-quotes-followups-135.md)
- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)

## Relaciones históricas de migraciones

- quote_followups → habitual_clients (database/023_quote_followups.sql:28)
- quote_followups → quotes (database/023_quote_followups.sql:27)
- quote_followups → users (database/023_quote_followups.sql:29)
- quote_followups → users (database/023_quote_followups.sql:30)
- quote_followups → users (database/023_quote_followups.sql:31)

## Triggers declarados

