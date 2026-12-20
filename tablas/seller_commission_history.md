# seller_commission_history

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| seller_commission_history | C | backend/private/users_sales.php | 74 |
| seller_commission_history | R | backend/private/users_sales.php | 46 |
| seller_commission_history | R | backend/private/users_sales.php | 56 |
| seller_commission_history | R | backend/private/users_sales.php | 69 |
| seller_commission_history | R | backend/private/users_sales.php | 106 |

## Rutas candidatas

- [GET /users/commissions](../procesos/users_sales-get-users-commissions-44.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- sale_commission_snapshots → seller_commission_history (database/087_sale_commission_snapshots.sql:20)
- seller_commission_history → businesses (database/086_seller_commission_history.sql:15)
- seller_commission_history → users (database/086_seller_commission_history.sql:16)
- seller_commission_history → users (database/086_seller_commission_history.sql:17)

## Triggers declarados

