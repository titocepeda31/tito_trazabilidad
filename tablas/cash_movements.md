# cash_movements

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_movements | C | backend/private/cash_register.php | 105 |
| cash_movements | C | backend/private/cash_register.php | 144 |
| cash_movements | C | backend/private/cash_register.php | 467 |
| cash_movements | R | backend/private/cash_register.php | 164 |
| cash_movements | R | backend/private/cash_register.php | 261 |
| cash_movements | R | backend/private/cash_register.php | 456 |

## Rutas candidatas

- [GET /cash/current](../procesos/cash_register-get-cash-current-225.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- cash_movements → quote_advance_movements (database/025_quote_advances.sql:40)

## Triggers declarados

