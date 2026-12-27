# bank_transfer_sale_references

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| bank_transfer_sale_references | C | backend/private/bank_transfers.php | 130 |
| bank_transfer_sale_references | R | backend/private/advance_refund_qa.php | 63 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 93 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 108 |
| bank_transfer_sale_references | R | backend/private/bank_transfers.php | 146 |

## Rutas candidatas

- [POST /credit/bank-transfers](../procesos/bank_transfers-post-credit-bank-transfers-234.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales](../procesos/index-post-sales-323.md)

## Relaciones históricas de migraciones

- bank_transfer_sale_references → businesses (database/100_bank_transfer_receipts.sql:87)
- bank_transfer_sale_references → sales (database/100_bank_transfer_receipts.sql:86)
- bank_transfer_sale_references → users (database/100_bank_transfer_receipts.sql:88)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 80 | condicional/candidato |
| CREATE | PRIMARY | primary | (sale_id) | database/100_bank_transfer_receipts.sql | 80 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 81 | condicional/candidato |
| CREATE | COLUMN | bank_reference | VARCHAR(120); NOT NULL | database/100_bank_transfer_receipts.sql | 82 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/100_bank_transfer_receipts.sql | 83 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/100_bank_transfer_receipts.sql | 84 | condicional/candidato |
| CREATE | UNIQUE | uq_direct_transfer_ref | (business_id, bank_reference) | database/100_bank_transfer_receipts.sql | 85 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (sale_id) → sales(id) | database/100_bank_transfer_receipts.sql | 86 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/100_bank_transfer_receipts.sql | 87 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/100_bank_transfer_receipts.sql | 88 | condicional/candidato |
