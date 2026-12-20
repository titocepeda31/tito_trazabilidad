# credit_refund_payment_links

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_refund_payment_links | C | backend/private/credit_refund_allocations.php | 51 |
| credit_refund_payment_links | R | backend/private/credit_operations.php | 278 |
| credit_refund_payment_links | R | backend/private/credit_refund_allocations.php | 20 |
| credit_refund_payment_links | R | backend/private/credit_refund_allocations.php | 23 |

## Rutas candidatas


## Relaciones históricas de migraciones

- credit_refund_payment_links → businesses (database/097_credit_refund_payment_links.sql:11)
- credit_refund_payment_links → credit_accounts (database/097_credit_refund_payment_links.sql:12)
- credit_refund_payment_links → credit_payments (database/097_credit_refund_payment_links.sql:13)
- credit_refund_payment_links → credit_refunds (database/097_credit_refund_payment_links.sql:10)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | refund_id | BIGINT UNSIGNED; NOT NULL | database/097_credit_refund_payment_links.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (refund_id) | database/097_credit_refund_payment_links.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/097_credit_refund_payment_links.sql | 5 | condicional/candidato |
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/097_credit_refund_payment_links.sql | 6 | condicional/candidato |
| CREATE | COLUMN | payment_id | BIGINT UNSIGNED; NOT NULL | database/097_credit_refund_payment_links.sql | 7 | condicional/candidato |
| CREATE | COLUMN | instrument | VARCHAR(24); NOT NULL | database/097_credit_refund_payment_links.sql | 8 | condicional/candidato |
| CREATE | KEY | idx_credit_refund_payment | (business_id, account_id, payment_id) | database/097_credit_refund_payment_links.sql | 9 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (refund_id) → credit_refunds(id) | database/097_credit_refund_payment_links.sql | 10 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/097_credit_refund_payment_links.sql | 11 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_accounts(id) | database/097_credit_refund_payment_links.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (payment_id) → credit_payments(id) | database/097_credit_refund_payment_links.sql | 13 | condicional/candidato |
