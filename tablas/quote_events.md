# quote_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_events | C | backend/private/quotes.php | 40 |
| quote_events | R | backend/private/quotes.php | 54 |
| quote_events | R | backend/private/quotes.php | 223 |
| quote_events | R | backend/private/quotes.php | 597 |

## Rutas candidatas

- [POST /quotes](../procesos/quotes-post-quotes-249.md)

## Relaciones históricas de migraciones

- quote_events → quotes (database/018_quote_workflow.sql:21)
- quote_events → users (database/018_quote_workflow.sql:22)

## Triggers declarados

