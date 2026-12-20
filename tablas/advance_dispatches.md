# advance_dispatches

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| advance_dispatches | C | backend/private/advance_dispatches.php | 142 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 18 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 47 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 72 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 199 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 224 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 236 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 243 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 260 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 281 |
| advance_dispatches | R | backend/private/advance_dispatches.php | 287 |
| advance_dispatches | R | backend/private/advance_reversals.php | 51 |
| advance_dispatches | R | backend/private/advance_reversals.php | 57 |
| advance_dispatches | R | backend/private/advance_reversals.php | 64 |
| advance_dispatches | R | backend/private/advance_reversals.php | 135 |
| advance_dispatches | R | backend/private/advance_warranties.php | 81 |
| advance_dispatches | R | backend/private/advance_warranties.php | 118 |
| advance_dispatches | U | backend/private/advance_dispatches.php | 170 |
| advance_dispatches | U | backend/private/advance_dispatches.php | 294 |

## Rutas candidatas

- [GET /dte/advance-dispatches](../procesos/advance_dispatches-get-dte-advance-dispatches-231.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)
- [POST /sales](../procesos/index-post-sales-288.md)

## Relaciones históricas de migraciones

- advance_dispatch_items → advance_dispatches (database/101_advance_dispatches.sql:51)
- advance_dispatches → businesses (database/101_advance_dispatches.sql:30)
- advance_dispatches → dte_sale_test_attempts (database/101_advance_dispatches.sql:35)
- advance_dispatches → sales (database/101_advance_dispatches.sql:32)
- advance_dispatches → serial_reservations (database/101_advance_dispatches.sql:31)
- advance_dispatches → users (database/101_advance_dispatches.sql:34)
- advance_dispatches → warehouses (database/101_advance_dispatches.sql:33)
- advance_reversal_execution_items → advance_dispatches (database/104_advance_reversal_executions.sql:77)
- sale_warranty_coverages → advance_dispatches (database/102_advance_dispatch_warranties.sql:57)

## Triggers declarados

