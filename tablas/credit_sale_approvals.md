# credit_sale_approvals

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_sale_approvals | C | backend/private/habitual_credit.php | 372 |
| credit_sale_approvals | R | backend/private/credit_approvals.php | 17 |
| credit_sale_approvals | R | backend/private/credit_approvals.php | 35 |
| credit_sale_approvals | R | backend/private/credit_approvals.php | 49 |
| credit_sale_approvals | U | backend/private/credit_approvals.php | 55 |
| credit_sale_approvals | U | backend/private/credit_approvals.php | 63 |
| credit_sale_approvals | U | backend/private/habitual_credit.php | 406 |

## Rutas candidatas

- [GET /credit/approvals](../procesos/credit_approvals-get-credit-approvals-33.md)
- [GET /credit/approvals/mine/{rid}](../procesos/credit_approvals-get-credit-approvals-mine-rid-39.md)
- [POST /credit/approvals/mine/{rid}/cancel](../procesos/credit_approvals-post-credit-approvals-mine-rid-cancel-59.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)

## Relaciones históricas de migraciones

- credit_sale_approvals → businesses (database/092_credit_sale_approvals.sql:24)
- credit_sale_approvals → habitual_clients (database/092_credit_sale_approvals.sql:26)
- credit_sale_approvals → sales (database/092_credit_sale_approvals.sql:28)
- credit_sale_approvals → users (database/092_credit_sale_approvals.sql:25)
- credit_sale_approvals → users (database/092_credit_sale_approvals.sql:27)

## Triggers declarados

