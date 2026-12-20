# dte_nc_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nc_reconciliations | C | backend/private/dte_nc_reconciliation.php | 57 |
| dte_nc_reconciliations | R | backend/private/dte_commercial_mail.php | 24 |
| dte_nc_reconciliations | R | backend/private/dte_nc_reconciliation.php | 18 |
| dte_nc_reconciliations | R | backend/private/dte_nc_reconciliation.php | 33 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nc_reconciliations → businesses (database/065_dte_nc_reconciliations.sql:17)
- dte_nc_reconciliations → dte_external_credit_notes (database/065_dte_nc_reconciliations.sql:19)
- dte_nc_reconciliations → dte_nc_attempts (database/065_dte_nc_reconciliations.sql:18)
- dte_nc_reconciliations → users (database/065_dte_nc_reconciliations.sql:20)

## Triggers declarados

