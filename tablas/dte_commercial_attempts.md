# dte_commercial_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_commercial_attempts | C | backend/private/dte_commercial_emission.php | 94 |
| dte_commercial_attempts | R | backend/private/dte_commercial_emission.php | 18 |
| dte_commercial_attempts | R | backend/private/dte_commercial_mail.php | 20 |
| dte_commercial_attempts | R | backend/private/dte_commercial_reconciliation.php | 71 |
| dte_commercial_attempts | R | backend/private/dte_commercial_reconciliation.php | 84 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 57 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 67 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 73 |
| dte_commercial_attempts | R | backend/private/dte_commercial_recovery.php | 81 |
| dte_commercial_attempts | R | backend/private/dte_registry.php | 103 |
| dte_commercial_attempts | U | backend/private/dte_commercial_emission.php | 99 |
| dte_commercial_attempts | U | backend/private/dte_commercial_recovery.php | 85 |

## Rutas candidatas

- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)

## Relaciones históricas de migraciones

- dte_commercial_attempts → businesses (database/061_dte_commercial_attempts.sql:32)
- dte_commercial_attempts → dte_documents (database/061_dte_commercial_attempts.sql:34)
- dte_commercial_attempts → dte_tax_reviews (database/061_dte_commercial_attempts.sql:35)
- dte_commercial_attempts → sales (database/061_dte_commercial_attempts.sql:33)
- dte_commercial_attempts → users (database/061_dte_commercial_attempts.sql:36)
- dte_commercial_queries → dte_commercial_attempts (database/063_dte_commercial_queries.sql:15)
- dte_commercial_reconciliations → dte_commercial_attempts (database/062_dte_commercial_reconciliations.sql:18)

## Triggers declarados

