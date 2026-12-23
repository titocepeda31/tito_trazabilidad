# quote_commercial_versions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_commercial_versions | C | backend/private/quote_commercial.php | 75 |
| quote_commercial_versions | R | backend/private/quote_commercial.php | 19 |
| quote_commercial_versions | R | backend/private/quote_commercial.php | 85 |

## Rutas candidatas

- [GET /quotes](../procesos/quotes-get-quotes-214.md)
- [POST /quotes](../procesos/quotes-post-quotes-270.md)

## Relaciones históricas de migraciones

- quote_advance_uf_snapshots → quote_commercial_versions (database/044_quote_advance_uf_snapshots.sql:19)
- quote_commercial_versions → business_uf_rates (database/041_quote_commercial_versions.sql:23)
- quote_commercial_versions → businesses (database/041_quote_commercial_versions.sql:21)
- quote_commercial_versions → quotes (database/041_quote_commercial_versions.sql:22)
- quote_commercial_versions → users (database/041_quote_commercial_versions.sql:24)
- sale_commercial_snapshots → quote_commercial_versions (database/042_sale_commercial_snapshots.sql:24)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/041_quote_commercial_versions.sql | 6 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/041_quote_commercial_versions.sql | 6 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/041_quote_commercial_versions.sql | 7 | condicional/candidato |
| CREATE | COLUMN | quote_id | BIGINT UNSIGNED; NOT NULL | database/041_quote_commercial_versions.sql | 8 | condicional/candidato |
| CREATE | COLUMN | revision | INT UNSIGNED; NOT NULL | database/041_quote_commercial_versions.sql | 9 | condicional/candidato |
| CREATE | COLUMN | operation_unit | ENUM(valores omitidos); NOT NULL | database/041_quote_commercial_versions.sql | 10 | condicional/candidato |
| CREATE | COLUMN | reference_date | DATE; NOT NULL | database/041_quote_commercial_versions.sql | 11 | condicional/candidato |
| CREATE | COLUMN | uf_rate_id | BIGINT UNSIGNED; NOT NULL | database/041_quote_commercial_versions.sql | 12 | condicional/candidato |
| CREATE | COLUMN | clp_per_uf | DECIMAL(12,2); NOT NULL | database/041_quote_commercial_versions.sql | 13 | condicional/candidato |
| CREATE | COLUMN | total_clp | BIGINT UNSIGNED; NOT NULL | database/041_quote_commercial_versions.sql | 14 | condicional/candidato |
| CREATE | COLUMN | total_uf | DECIMAL(23,6); NOT NULL | database/041_quote_commercial_versions.sql | 15 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | LONGTEXT; NOT NULL | database/041_quote_commercial_versions.sql | 16 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/041_quote_commercial_versions.sql | 17 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/041_quote_commercial_versions.sql | 18 | condicional/candidato |
| CREATE | UNIQUE | uq_quote_commercial_revision | (business_id, quote_id, revision) | database/041_quote_commercial_versions.sql | 19 | condicional/candidato |
| CREATE | KEY | idx_quote_commercial_current | (quote_id, id) | database/041_quote_commercial_versions.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/041_quote_commercial_versions.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (quote_id) → quotes(id) | database/041_quote_commercial_versions.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (uf_rate_id) → business_uf_rates(id) | database/041_quote_commercial_versions.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/041_quote_commercial_versions.sql | 24 | condicional/candidato |
