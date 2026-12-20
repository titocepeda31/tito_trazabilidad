# dte_nd_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_nd_attempts | C | backend/private/dte_nd_emission.php | 81 |
| dte_nd_attempts | R | backend/private/dte_commercial_mail.php | 28 |
| dte_nd_attempts | R | backend/private/dte_nd_emission.php | 13 |
| dte_nd_attempts | R | backend/private/dte_nd_reconciliation.php | 17 |
| dte_nd_attempts | R | backend/private/dte_nd_reconciliation.php | 32 |
| dte_nd_attempts | R | backend/private/dte_nd_recovery.php | 26 |
| dte_nd_attempts | R | backend/private/dte_nd_recovery.php | 36 |
| dte_nd_attempts | R | backend/private/dte_nd_recovery.php | 42 |
| dte_nd_attempts | R | backend/private/dte_nd_recovery.php | 50 |
| dte_nd_attempts | U | backend/private/dte_nd_emission.php | 85 |
| dte_nd_attempts | U | backend/private/dte_nd_recovery.php | 53 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_nd_attempts → businesses (database/067_dte_nd_attempts.sql:27)
- dte_nd_attempts → dte_debit_note_drafts (database/067_dte_nd_attempts.sql:29)
- dte_nd_attempts → dte_original_documents (database/067_dte_nd_attempts.sql:28)
- dte_nd_attempts → dte_original_verifications (database/067_dte_nd_attempts.sql:30)
- dte_nd_attempts → users (database/067_dte_nd_attempts.sql:31)
- dte_nd_queries → dte_nd_attempts (database/068_dte_nd_recovery.sql:29)
- dte_nd_reconciliations → dte_nd_attempts (database/068_dte_nd_recovery.sql:13)

## Triggers declarados

