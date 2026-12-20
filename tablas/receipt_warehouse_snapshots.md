# receipt_warehouse_snapshots

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| receipt_warehouse_snapshots | C | backend/private/receipts.php | 179 |
| receipt_warehouse_snapshots | R | backend/private/receipts.php | 55 |
| receipt_warehouse_snapshots | R | backend/private/receipts.php | 63 |
| receipt_warehouse_snapshots | R | backend/private/traceability.php | 9 |

## Rutas candidatas

- [GET /receipts](../procesos/receipts-get-receipts-52.md)
- [GET /traceability/units](../procesos/traceability-get-traceability-units-48.md)
- [POST /receipts](../procesos/receipts-post-receipts-73.md)

## Relaciones históricas de migraciones

- receipt_warehouse_snapshots → businesses (database/010_receipt_warehouses.sql:13)
- receipt_warehouse_snapshots → goods_receipts (database/010_receipt_warehouses.sql:11)
- receipt_warehouse_snapshots → warehouses (database/010_receipt_warehouses.sql:12)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | receipt_id | BIGINT UNSIGNED; NOT NULL | database/010_receipt_warehouses.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (receipt_id) | database/010_receipt_warehouses.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/010_receipt_warehouses.sql | 5 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/010_receipt_warehouses.sql | 6 | condicional/candidato |
| CREATE | COLUMN | warehouse_name | VARCHAR(120); NOT NULL | database/010_receipt_warehouses.sql | 7 | condicional/candidato |
| CREATE | COLUMN | warehouse_code | VARCHAR(80); NOT NULL | database/010_receipt_warehouses.sql | 8 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/010_receipt_warehouses.sql | 9 | condicional/candidato |
| CREATE | KEY | idx_receipt_warehouse | (business_id, warehouse_id, receipt_id) | database/010_receipt_warehouses.sql | 10 | condicional/candidato |
| CREATE | FOREIGN | fk_receipt_location_receipt | (receipt_id) → goods_receipts(id) | database/010_receipt_warehouses.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | fk_receipt_location_warehouse | (warehouse_id) → warehouses(id) | database/010_receipt_warehouses.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | fk_receipt_location_business | (business_id) → businesses(id) | database/010_receipt_warehouses.sql | 13 | condicional/candidato |
