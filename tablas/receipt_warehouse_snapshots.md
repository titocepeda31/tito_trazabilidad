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

