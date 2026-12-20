# dte_credit_note_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_credit_note_drafts | C | backend/private/dte_credit_notes.php | 101 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 18 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 20 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 72 |
| dte_credit_note_drafts | R | backend/private/dte_credit_notes.php | 99 |
| dte_credit_note_drafts | R | backend/private/dte_external_credit_notes.php | 56 |
| dte_credit_note_drafts | R | backend/private/dte_nc_discards.php | 40 |
| dte_credit_note_drafts | R | backend/private/dte_nc_emission.php | 53 |
| dte_credit_note_drafts | R | backend/private/dte_nc_emission.php | 71 |
| dte_credit_note_drafts | R | backend/private/dte_nc_emission.php | 84 |
| dte_credit_note_drafts | R | backend/private/dte_nc_reconciliation.php | 40 |
| dte_credit_note_drafts | U | backend/private/dte_nc_discards.php | 46 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_credit_note_discards → dte_credit_note_drafts (database/056_dte_credit_note_discards.sql:26)
- dte_credit_note_drafts → businesses (database/053_dte_credit_note_drafts.sql:19)
- dte_credit_note_drafts → dte_original_documents (database/053_dte_credit_note_drafts.sql:20)
- dte_credit_note_drafts → users (database/053_dte_credit_note_drafts.sql:21)
- dte_external_credit_notes → dte_credit_note_drafts (database/055_dte_external_credit_notes.sql:29)
- dte_nc_attempts → dte_credit_note_drafts (database/064_dte_nc_attempts.sql:29)

## Triggers declarados

