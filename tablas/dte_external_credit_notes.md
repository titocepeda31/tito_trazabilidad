# dte_external_credit_notes

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_external_credit_notes | C | backend/private/dte_external_credit_notes.php | 66 |
| dte_external_credit_notes | C | backend/private/dte_nc_reconciliation.php | 55 |
| dte_external_credit_notes | R | backend/private/dte_external_credit_notes.php | 53 |
| dte_external_credit_notes | R | backend/private/dte_external_credit_notes.php | 63 |
| dte_external_credit_notes | R | backend/private/dte_nc_discards.php | 43 |
| dte_external_credit_notes | R | backend/private/dte_nc_emission.php | 56 |
| dte_external_credit_notes | R | backend/private/dte_nc_reconciliation.php | 49 |
| dte_external_credit_notes | R | backend/private/dte_nc_recovery.php | 51 |
| dte_external_credit_notes | R | backend/private/dte_review_folio_checks.php | 34 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_external_credit_notes → businesses (database/055_dte_external_credit_notes.sql:27)
- dte_external_credit_notes → dte_credit_note_drafts (database/055_dte_external_credit_notes.sql:29)
- dte_external_credit_notes → dte_original_documents (database/055_dte_external_credit_notes.sql:28)
- dte_external_credit_notes → dte_original_verifications (database/055_dte_external_credit_notes.sql:30)
- dte_external_credit_notes → users (database/055_dte_external_credit_notes.sql:31)
- dte_nc_reconciliations → dte_external_credit_notes (database/065_dte_nc_reconciliations.sql:19)

## Triggers declarados

