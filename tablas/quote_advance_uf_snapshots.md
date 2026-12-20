# quote_advance_uf_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_advance_uf_snapshots | C | backend/private/quote_advance_uf.php | 86 |
| quote_advance_uf_snapshots | R | backend/private/quote_advance_uf.php | 32 |

## Rutas candidatas


## Relaciones históricas de migraciones

- quote_advance_uf_snapshots → business_uf_rates (database/044_quote_advance_uf_snapshots.sql:20)
- quote_advance_uf_snapshots → businesses (database/044_quote_advance_uf_snapshots.sql:17)
- quote_advance_uf_snapshots → quote_advance_movements (database/044_quote_advance_uf_snapshots.sql:16)
- quote_advance_uf_snapshots → quote_advance_uf_snapshots (database/044_quote_advance_uf_snapshots.sql:21)
- quote_advance_uf_snapshots → quote_commercial_versions (database/044_quote_advance_uf_snapshots.sql:19)
- quote_advance_uf_snapshots → quotes (database/044_quote_advance_uf_snapshots.sql:18)

## Triggers declarados

