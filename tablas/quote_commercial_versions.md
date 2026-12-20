# quote_commercial_versions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_commercial_versions | C | backend/private/quote_commercial.php | 75 |
| quote_commercial_versions | R | backend/private/quote_commercial.php | 19 |
| quote_commercial_versions | R | backend/private/quote_commercial.php | 85 |

## Rutas candidatas

- [GET /quotes](../procesos/quotes-get-quotes-203.md)
- [POST /quotes](../procesos/quotes-post-quotes-249.md)

## Relaciones históricas de migraciones

- quote_advance_uf_snapshots → quote_commercial_versions (database/044_quote_advance_uf_snapshots.sql:19)
- quote_commercial_versions → business_uf_rates (database/041_quote_commercial_versions.sql:23)
- quote_commercial_versions → businesses (database/041_quote_commercial_versions.sql:21)
- quote_commercial_versions → quotes (database/041_quote_commercial_versions.sql:22)
- quote_commercial_versions → users (database/041_quote_commercial_versions.sql:24)
- sale_commercial_snapshots → quote_commercial_versions (database/042_sale_commercial_snapshots.sql:24)

## Triggers declarados

