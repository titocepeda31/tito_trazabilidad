# quote_dispatches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_dispatches | C | backend/private/quotes.php | 742 |
| quote_dispatches | R | backend/private/dte_dispatch_guides.php | 40 |
| quote_dispatches | R | backend/private/dte_dispatch_guides.php | 65 |
| quote_dispatches | R | backend/private/dte_dispatch_guides.php | 70 |
| quote_dispatches | R | backend/private/habitual_credit.php | 166 |
| quote_dispatches | R | backend/private/quotes.php | 98 |
| quote_dispatches | R | backend/private/quotes.php | 236 |
| quote_dispatches | R | backend/private/quotes.php | 588 |

## Rutas candidatas

- [GET /dte/dispatch-guides](../procesos/dte_dispatch_guides-get-dte-dispatch-guides-62.md)

## Relaciones históricas de migraciones

- dte_dispatch_guide_drafts → quote_dispatches (database/058_dte_dispatch_guide_drafts.sql:27)
- dte_guide_attempts → quote_dispatches (database/069_dte_guide_attempts.sql:30)
- quote_dispatches → quotes (database/021_quote_partial_dispatch.sql:25)
- quote_dispatches → sales (database/021_quote_partial_dispatch.sql:27)
- quote_dispatches → serial_reservations (database/021_quote_partial_dispatch.sql:26)
- quote_dispatches → users (database/021_quote_partial_dispatch.sql:28)

## Triggers declarados

