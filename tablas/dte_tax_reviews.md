# dte_tax_reviews

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_tax_reviews | C | backend/private/dte_tax.php | 150 |
| dte_tax_reviews | R | backend/private/dte_attempt_history.php | 55 |
| dte_tax_reviews | R | backend/private/dte_commercial_emission.php | 85 |
| dte_tax_reviews | R | backend/private/dte_commercial_reconciliation.php | 93 |
| dte_tax_reviews | R | backend/private/dte_guide_emission.php | 76 |
| dte_tax_reviews | R | backend/private/dte_guide_reconciliation.php | 64 |
| dte_tax_reviews | R | backend/private/dte_originals.php | 103 |
| dte_tax_reviews | R | backend/private/dte_originals.php | 143 |
| dte_tax_reviews | R | backend/private/dte_provider_preview.php | 125 |
| dte_tax_reviews | R | backend/private/dte_tax.php | 102 |
| dte_tax_reviews | R | backend/private/dte_tax.php | 136 |
| dte_tax_reviews | R | backend/private/dte_tax.php | 148 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_commercial_attempts → dte_tax_reviews (database/061_dte_commercial_attempts.sql:35)
- dte_guide_attempts → dte_tax_reviews (database/069_dte_guide_attempts.sql:32)
- dte_original_documents → dte_tax_reviews (database/052_dte_original_documents.sql:36)
- dte_tax_reviews → businesses (database/037_dte_tax_reviews.sql:40)
- dte_tax_reviews → dte_documents (database/037_dte_tax_reviews.sql:38)
- dte_tax_reviews → users (database/037_dte_tax_reviews.sql:42)

## Triggers declarados

