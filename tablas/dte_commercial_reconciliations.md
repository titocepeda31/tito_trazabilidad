# dte_commercial_reconciliations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_commercial_reconciliations | C | backend/private/dte_commercial_reconciliation.php | 109 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_emission.php | 36 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_mail.php | 20 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_reconciliation.php | 72 |
| dte_commercial_reconciliations | R | backend/private/dte_commercial_reconciliation.php | 85 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_commercial_reconciliations → businesses (database/062_dte_commercial_reconciliations.sql:17)
- dte_commercial_reconciliations → dte_commercial_attempts (database/062_dte_commercial_reconciliations.sql:18)
- dte_commercial_reconciliations → dte_original_documents (database/062_dte_commercial_reconciliations.sql:19)
- dte_commercial_reconciliations → users (database/062_dte_commercial_reconciliations.sql:20)

## Triggers declarados

