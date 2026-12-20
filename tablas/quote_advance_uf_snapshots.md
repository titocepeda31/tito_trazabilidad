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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | movement_id | BIGINT UNSIGNED; NOT NULL | database/044_quote_advance_uf_snapshots.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (movement_id) | database/044_quote_advance_uf_snapshots.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/044_quote_advance_uf_snapshots.sql | 5 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/044_quote_advance_uf_snapshots.sql | 6 | condicional/candidato |
| CREATE | COLUMN | quote_version_id | BIGINT UNSIGNED; NOT NULL | database/044_quote_advance_uf_snapshots.sql | 7 | condicional/candidato |
| CREATE | COLUMN | movement_date | DATE; NOT NULL | database/044_quote_advance_uf_snapshots.sql | 8 | condicional/candidato |
| CREATE | COLUMN | uf_rate_id | BIGINT UNSIGNED; NOT NULL | database/044_quote_advance_uf_snapshots.sql | 9 | condicional/candidato |
| CREATE | COLUMN | reference_date | DATE; NOT NULL | database/044_quote_advance_uf_snapshots.sql | 10 | condicional/candidato |
| CREATE | COLUMN | clp_per_uf | DECIMAL(12,2); NOT NULL | database/044_quote_advance_uf_snapshots.sql | 11 | condicional/candidato |
| CREATE | COLUMN | amount_uf | DECIMAL(23,6); NOT NULL | database/044_quote_advance_uf_snapshots.sql | 12 | condicional/candidato |
| CREATE | COLUMN | reverses_movement_id | BIGINT UNSIGNED; NULL | database/044_quote_advance_uf_snapshots.sql | 13 | condicional/candidato |
| CREATE | UNIQUE | uq_advance_uf_reversal | (reverses_movement_id) | database/044_quote_advance_uf_snapshots.sql | 14 | condicional/candidato |
| CREATE | KEY | idx_advance_uf_quote | (business_id, quote_id, movement_id) | database/044_quote_advance_uf_snapshots.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (movement_id) → quote_advance_movements(id) | database/044_quote_advance_uf_snapshots.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/044_quote_advance_uf_snapshots.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (quote_id) → quotes(id) | database/044_quote_advance_uf_snapshots.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (quote_version_id) → quote_commercial_versions(id) | database/044_quote_advance_uf_snapshots.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (uf_rate_id) → business_uf_rates(id) | database/044_quote_advance_uf_snapshots.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (reverses_movement_id) → quote_advance_uf_snapshots(movement_id) | database/044_quote_advance_uf_snapshots.sql | 21 | condicional/candidato |
