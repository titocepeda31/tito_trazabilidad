# dte_original_documents

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_original_documents | C | backend/private/dte_commercial_reconciliation.php | 107 |
| dte_original_documents | C | backend/private/dte_originals.php | 150 |
| dte_original_documents | R | backend/private/client_commercial_summary.php | 49 |
| dte_original_documents | R | backend/private/dashboard_operations.php | 40 |
| dte_original_documents | R | backend/private/dte_card_policy.php | 91 |
| dte_original_documents | R | backend/private/dte_commercial_emission.php | 34 |
| dte_original_documents | R | backend/private/dte_commercial_mail.php | 24 |
| dte_original_documents | R | backend/private/dte_commercial_mail.php | 28 |
| dte_original_documents | R | backend/private/dte_commercial_reconciliation.php | 91 |
| dte_original_documents | R | backend/private/dte_commercial_recovery.php | 82 |
| dte_original_documents | R | backend/private/dte_credit_notes.php | 12 |
| dte_original_documents | R | backend/private/dte_original_verifications.php | 38 |
| dte_original_documents | R | backend/private/dte_original_verifications.php | 52 |
| dte_original_documents | R | backend/private/dte_originals.php | 13 |
| dte_original_documents | R | backend/private/dte_originals.php | 115 |
| dte_original_documents | R | backend/private/dte_originals.php | 121 |
| dte_original_documents | R | backend/private/dte_originals.php | 138 |
| dte_original_documents | R | backend/private/dte_registry.php | 106 |
| dte_original_documents | R | backend/private/dte_review_folio_checks.php | 33 |

## Rutas candidatas

- [GET /dte/originals](../procesos/dte_originals-get-dte-originals-110.md)
- [GET /dte/sales-review](../procesos/dte_registry-get-dte-sales-review-133.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)

## Relaciones históricas de migraciones

- dte_commercial_reconciliations → dte_original_documents (database/062_dte_commercial_reconciliations.sql:19)
- dte_credit_note_discards → dte_original_documents (database/056_dte_credit_note_discards.sql:28)
- dte_credit_note_drafts → dte_original_documents (database/053_dte_credit_note_drafts.sql:20)
- dte_debit_note_drafts → dte_original_documents (database/057_dte_debit_note_drafts.sql:19)
- dte_external_credit_notes → dte_original_documents (database/055_dte_external_credit_notes.sql:28)
- dte_nc_attempts → dte_original_documents (database/064_dte_nc_attempts.sql:28)
- dte_nd_attempts → dte_original_documents (database/067_dte_nd_attempts.sql:28)
- dte_original_documents → businesses (database/052_dte_original_documents.sql:33)
- dte_original_documents → dte_documents (database/052_dte_original_documents.sql:35)
- dte_original_documents → dte_tax_reviews (database/052_dte_original_documents.sql:36)
- dte_original_documents → sales (database/052_dte_original_documents.sql:34)
- dte_original_documents → users (database/052_dte_original_documents.sql:37)
- dte_original_verifications → dte_original_documents (database/054_dte_original_verifications.sql:21)

## Triggers declarados

