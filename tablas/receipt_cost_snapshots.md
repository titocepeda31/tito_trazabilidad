# receipt_cost_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| receipt_cost_snapshots | C | backend/private/receipt_costs.php | 43 |
| receipt_cost_snapshots | R | backend/private/receipt_costs.php | 50 |

## Rutas candidatas

- [GET /products](../procesos/index-get-products-228.md)
- [GET /receipts](../procesos/receipts-get-receipts-53.md)
- [POST /receipts](../procesos/receipts-post-receipts-76.md)

## Relaciones históricas de migraciones

- receipt_cost_snapshots → businesses (database/111_receipt_cost_snapshots.sql:15)
- receipt_cost_snapshots → goods_receipts (database/111_receipt_cost_snapshots.sql:14)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | receipt_id | BIGINT UNSIGNED; NOT NULL | database/111_receipt_cost_snapshots.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (receipt_id) | database/111_receipt_cost_snapshots.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/111_receipt_cost_snapshots.sql | 5 | condicional/candidato |
| CREATE | COLUMN | source | ENUM(valores omitidos); NOT NULL | database/111_receipt_cost_snapshots.sql | 6 | condicional/candidato |
| CREATE | COLUMN | base_clp | BIGINT UNSIGNED; NOT NULL | database/111_receipt_cost_snapshots.sql | 7 | condicional/candidato |
| CREATE | COLUMN | vat_clp | BIGINT UNSIGNED; NOT NULL | database/111_receipt_cost_snapshots.sql | 8 | condicional/candidato |
| CREATE | COLUMN | gross_clp | BIGINT UNSIGNED; NOT NULL | database/111_receipt_cost_snapshots.sql | 9 | condicional/candidato |
| CREATE | COLUMN | effective_cost_clp | BIGINT UNSIGNED; NULL | database/111_receipt_cost_snapshots.sql | 10 | condicional/candidato |
| CREATE | COLUMN | lines_json | MEDIUMTEXT; NOT NULL; CHECK declarado | database/111_receipt_cost_snapshots.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/111_receipt_cost_snapshots.sql | 12 | condicional/candidato |
| CREATE | KEY | ix_receipt_cost_business | (business_id, receipt_id) | database/111_receipt_cost_snapshots.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (receipt_id) → goods_receipts(id) | database/111_receipt_cost_snapshots.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/111_receipt_cost_snapshots.sql | 15 | condicional/candidato |
