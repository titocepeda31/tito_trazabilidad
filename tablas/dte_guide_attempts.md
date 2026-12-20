# dte_guide_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_guide_attempts | C | backend/private/dte_guide_emission.php | 109 |
| dte_guide_attempts | R | backend/private/dte_commercial_mail.php | 32 |
| dte_guide_attempts | R | backend/private/dte_guide_emission.php | 13 |
| dte_guide_attempts | R | backend/private/dte_guide_reconciliation.php | 39 |
| dte_guide_attempts | R | backend/private/dte_guide_reconciliation.php | 54 |
| dte_guide_attempts | R | backend/private/dte_guide_reconciliation.php | 80 |
| dte_guide_attempts | R | backend/private/dte_guide_reconciliation.php | 87 |
| dte_guide_attempts | R | backend/private/dte_guide_reconciliation.php | 96 |
| dte_guide_attempts | R | backend/private/dte_guide_recovery.php | 26 |
| dte_guide_attempts | R | backend/private/dte_guide_recovery.php | 36 |
| dte_guide_attempts | R | backend/private/dte_guide_recovery.php | 42 |
| dte_guide_attempts | R | backend/private/dte_guide_recovery.php | 50 |
| dte_guide_attempts | U | backend/private/dte_guide_emission.php | 113 |
| dte_guide_attempts | U | backend/private/dte_guide_recovery.php | 53 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_guide_attempts → businesses (database/069_dte_guide_attempts.sql:29)
- dte_guide_attempts → dte_dispatch_guide_drafts (database/069_dte_guide_attempts.sql:31)
- dte_guide_attempts → dte_tax_reviews (database/069_dte_guide_attempts.sql:32)
- dte_guide_attempts → quote_dispatches (database/069_dte_guide_attempts.sql:30)
- dte_guide_attempts → users (database/069_dte_guide_attempts.sql:33)
- dte_guide_queries → dte_guide_attempts (database/070_dte_guide_recovery.sql:29)
- dte_guide_reconciliations → dte_guide_attempts (database/070_dte_guide_recovery.sql:13)

## Triggers declarados

