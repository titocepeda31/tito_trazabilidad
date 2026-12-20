# cash_drawer_fund_history

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawer_fund_history | C | backend/private/cash_register.php | 54 |
| cash_drawer_fund_history | R | backend/private/cash_register.php | 328 |

## Rutas candidatas

- [POST /cash/drawers](../procesos/cash_register-post-cash-drawers-281.md)

## Relaciones históricas de migraciones

- cash_drawer_fund_history → businesses (database/085_cash_drawer_fund_history.sql:15)
- cash_drawer_fund_history → cash_drawers (database/085_cash_drawer_fund_history.sql:16)
- cash_drawer_fund_history → users (database/085_cash_drawer_fund_history.sql:17)

## Triggers declarados

