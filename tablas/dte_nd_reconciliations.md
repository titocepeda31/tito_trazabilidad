# dte_nd_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nd_reconciliations | C | backend/private/dte_nd_reconciliation.php | 49 |
| dte_nd_reconciliations | R | backend/private/dte_commercial_mail.php | 28 |
| dte_nd_reconciliations | R | backend/private/dte_nd_emission.php | 14 |
| dte_nd_reconciliations | R | backend/private/dte_nd_reconciliation.php | 18 |
| dte_nd_reconciliations | R | backend/private/dte_nd_reconciliation.php | 33 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nd_reconciliations → businesses (database/068_dte_nd_recovery.sql:12)
- dte_nd_reconciliations → dte_nd_attempts (database/068_dte_nd_recovery.sql:13)
- dte_nd_reconciliations → users (database/068_dte_nd_recovery.sql:14)

## Triggers declarados

