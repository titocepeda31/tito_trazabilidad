# dte_guide_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_guide_reconciliations | C | backend/private/dte_guide_reconciliation.php | 69 |
| dte_guide_reconciliations | R | backend/private/dte_commercial_mail.php | 32 |
| dte_guide_reconciliations | R | backend/private/dte_guide_emission.php | 14 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 40 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 55 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 89 |
| dte_guide_reconciliations | R | backend/private/dte_guide_reconciliation.php | 96 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_guide_reconciliations → businesses (database/070_dte_guide_recovery.sql:12)
- dte_guide_reconciliations → dte_guide_attempts (database/070_dte_guide_recovery.sql:13)
- dte_guide_reconciliations → users (database/070_dte_guide_recovery.sql:14)

## Triggers declarados

