# advance_dispatch_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatch_items | C | backend/private/advance_dispatches.php | 144 |
| advance_dispatch_items | R | backend/private/advance_dispatches.php | 49 |
| advance_dispatch_items | R | backend/private/advance_reversals.php | 57 |
| advance_dispatch_items | R | backend/private/advance_reversals.php | 135 |
| advance_dispatch_items | R | backend/private/advance_warranties.php | 84 |
| advance_dispatch_items | R | backend/private/advance_warranties.php | 86 |
| advance_dispatch_items | R | backend/private/advance_warranties.php | 118 |

## Rutas candidatas


## Relaciones históricas de migraciones

- advance_dispatch_items → advance_dispatches (database/101_advance_dispatches.sql:51)
- advance_dispatch_items → products (database/101_advance_dispatches.sql:53)
- advance_dispatch_items → sale_items (database/101_advance_dispatches.sql:52)
- advance_dispatch_items → stock_movements (database/101_advance_dispatches.sql:54)
- advance_dispatch_units → advance_dispatch_items (database/101_advance_dispatches.sql:66)
- advance_reversal_execution_items → advance_dispatch_items (database/104_advance_reversal_executions.sql:78)

## Triggers declarados

