# dte_nc_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nc_attempts | C | backend/private/dte_nc_emission.php | 94 |
| dte_nc_attempts | R | backend/private/dte_commercial_mail.php | 24 |
| dte_nc_attempts | R | backend/private/dte_nc_emission.php | 13 |
| dte_nc_attempts | R | backend/private/dte_nc_reconciliation.php | 17 |
| dte_nc_attempts | R | backend/private/dte_nc_reconciliation.php | 32 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 26 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 36 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 42 |
| dte_nc_attempts | R | backend/private/dte_nc_recovery.php | 50 |
| dte_nc_attempts | U | backend/private/dte_nc_emission.php | 98 |
| dte_nc_attempts | U | backend/private/dte_nc_recovery.php | 54 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nc_attempts → businesses (database/064_dte_nc_attempts.sql:27)
- dte_nc_attempts → dte_credit_note_drafts (database/064_dte_nc_attempts.sql:29)
- dte_nc_attempts → dte_original_documents (database/064_dte_nc_attempts.sql:28)
- dte_nc_attempts → dte_original_verifications (database/064_dte_nc_attempts.sql:30)
- dte_nc_attempts → users (database/064_dte_nc_attempts.sql:31)
- dte_nc_queries → dte_nc_attempts (database/066_dte_nc_queries.sql:14)
- dte_nc_reconciliations → dte_nc_attempts (database/065_dte_nc_reconciliations.sql:18)

## Triggers declarados

