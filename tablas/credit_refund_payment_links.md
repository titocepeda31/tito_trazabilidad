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

