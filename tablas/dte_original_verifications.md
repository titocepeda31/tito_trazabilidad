# dte_original_verifications

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_original_verifications | C | backend/private/dte_original_verifications.php | 57 |
| dte_original_verifications | R | backend/private/dte_nc_reconciliation.php | 44 |
| dte_original_verifications | R | backend/private/dte_nd_reconciliation.php | 44 |
| dte_original_verifications | R | backend/private/dte_original_verifications.php | 13 |
| dte_original_verifications | R | backend/private/dte_original_verifications.php | 32 |
| dte_original_verifications | R | backend/private/dte_original_verifications.php | 51 |

## Rutas candidatas

- [GET /dte/originals](../procesos/dte_originals-get-dte-originals-110.md)
- [POST /dte/documents](../procesos/dte-post-dte-documents-143.md)

## Relaciones históricas de migraciones

- dte_debit_note_drafts → dte_original_verifications (database/057_dte_debit_note_drafts.sql:20)
- dte_external_credit_notes → dte_original_verifications (database/055_dte_external_credit_notes.sql:30)
- dte_nc_attempts → dte_original_verifications (database/064_dte_nc_attempts.sql:30)
- dte_nd_attempts → dte_original_verifications (database/067_dte_nd_attempts.sql:30)
- dte_original_verifications → businesses (database/054_dte_original_verifications.sql:20)
- dte_original_verifications → dte_original_documents (database/054_dte_original_verifications.sql:21)
- dte_original_verifications → dte_original_verifications (database/054_dte_original_verifications.sql:22)
- dte_original_verifications → users (database/054_dte_original_verifications.sql:23)

## Triggers declarados

