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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/100_bank_transfer_receipts.sql | 36 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/100_bank_transfer_receipts.sql | 36 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 37 | condicional/candidato |
| CREATE | COLUMN | transfer_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 38 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 39 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/100_bank_transfer_receipts.sql | 40 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/100_bank_transfer_receipts.sql | 41 | condicional/candidato |
| CREATE | COLUMN | applied_clp | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 42 | condicional/candidato |
| CREATE | COLUMN | remaining_clp | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 43 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/100_bank_transfer_receipts.sql | 44 | condicional/candidato |
| CREATE | UNIQUE | uq_transfer_batch_request | (business_id, request_id) | database/100_bank_transfer_receipts.sql | 45 | condicional/candidato |
| CREATE | KEY | idx_transfer_batch_receipt | (business_id, transfer_id, id) | database/100_bank_transfer_receipts.sql | 46 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/100_bank_transfer_receipts.sql | 47 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (transfer_id) → bank_transfer_receipts(id) | database/100_bank_transfer_receipts.sql | 48 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/100_bank_transfer_receipts.sql | 49 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/100_bank_transfer_receipts.sql | 50 | condicional/candidato |
