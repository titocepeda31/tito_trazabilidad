# dte_documents

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_documents | C | backend/private/dte.php | 155 |
| dte_documents | R | backend/private/dte.php | 136 |
| dte_documents | R | backend/private/dte.php | 140 |
| dte_documents | R | backend/private/dte.php | 149 |
| dte_documents | R | backend/private/dte.php | 152 |
| dte_documents | R | backend/private/dte.php | 162 |
| dte_documents | R | backend/private/dte_attempt_history.php | 57 |
| dte_documents | R | backend/private/dte_card_policy.php | 92 |
| dte_documents | R | backend/private/dte_commercial_emission.php | 76 |
| dte_documents | R | backend/private/dte_commercial_emission.php | 87 |
| dte_documents | R | backend/private/dte_commercial_reconciliation.php | 92 |
| dte_documents | R | backend/private/dte_guide_emission.php | 73 |
| dte_documents | R | backend/private/dte_guide_reconciliation.php | 64 |
| dte_documents | R | backend/private/dte_originals.php | 105 |
| dte_documents | R | backend/private/dte_originals.php | 139 |
| dte_documents | R | backend/private/dte_provider_preview.php | 129 |
| dte_documents | R | backend/private/dte_registry.php | 102 |
| dte_documents | R | backend/private/dte_sale_issue.php | 17 |
| dte_documents | R | backend/private/dte_tax.php | 86 |
| dte_documents | R | backend/private/dte_tax.php | 135 |
| dte_documents | U | backend/private/dte.php | 165 |

## Rutas candidatas

- [GET /dte/documents](../procesos/dte-get-dte-documents-133.md)
- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)

## Relaciones históricas de migraciones

- dte_commercial_attempts → dte_documents (database/061_dte_commercial_attempts.sql:34)
- dte_documents → businesses (database/036_dte_drafts.sql:43)
- dte_documents → dte_config_versions (database/036_dte_drafts.sql:47)
- dte_documents → sales (database/036_dte_drafts.sql:45)
- dte_documents → users (database/036_dte_drafts.sql:49)
- dte_original_documents → dte_documents (database/052_dte_original_documents.sql:35)
- dte_tax_reviews → dte_documents (database/037_dte_tax_reviews.sql:38)

## Triggers declarados

