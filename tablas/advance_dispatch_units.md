# advance_dispatch_units

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatch_units | C | backend/private/advance_dispatches.php | 145 |
| advance_dispatch_units | R | backend/private/advance_dispatches.php | 51 |
| advance_dispatch_units | R | backend/private/advance_reversals.php | 64 |
| advance_dispatch_units | R | backend/private/advance_reversals.php | 150 |
| advance_dispatch_units | R | backend/private/advance_warranties.php | 88 |
| advance_dispatch_units | R | backend/private/advance_warranties.php | 89 |

## Rutas candidatas


## Relaciones históricas de migraciones

- advance_dispatch_units → advance_dispatch_items (database/101_advance_dispatches.sql:66)
- advance_dispatch_units → serial_units (database/101_advance_dispatches.sql:67)
- advance_reversal_execution_units → advance_dispatch_units (database/104_advance_reversal_executions.sql:93)

## Triggers declarados

