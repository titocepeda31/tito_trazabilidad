# bank_transfer_batches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_batches | C | backend/private/bank_transfers.php | 317 |
| bank_transfer_batches | R | backend/private/bank_transfers.php | 303 |

## Rutas candidatas


## Relaciones históricas de migraciones

- bank_transfer_allocations → bank_transfer_batches (database/100_bank_transfer_receipts.sql:72)
- bank_transfer_batches → bank_transfer_receipts (database/100_bank_transfer_receipts.sql:48)
- bank_transfer_batches → businesses (database/100_bank_transfer_receipts.sql:47)
- bank_transfer_batches → users (database/100_bank_transfer_receipts.sql:49)

## Triggers declarados

