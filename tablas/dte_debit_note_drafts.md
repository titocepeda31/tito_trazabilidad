# dte_debit_note_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_debit_note_drafts | C | backend/private/dte_debit_notes.php | 94 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 13 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 51 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 92 |
| dte_debit_note_drafts | R | backend/private/dte_debit_notes.php | 105 |
| dte_debit_note_drafts | R | backend/private/dte_nd_emission.php | 37 |
| dte_debit_note_drafts | R | backend/private/dte_nd_emission.php | 58 |
| dte_debit_note_drafts | R | backend/private/dte_nd_emission.php | 71 |
| dte_debit_note_drafts | R | backend/private/dte_nd_reconciliation.php | 40 |
| dte_debit_note_drafts | U | backend/private/dte_debit_notes.php | 108 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_debit_note_discards → dte_debit_note_drafts (database/057_dte_debit_note_drafts.sql:36)
- dte_debit_note_drafts → businesses (database/057_dte_debit_note_drafts.sql:18)
- dte_debit_note_drafts → dte_original_documents (database/057_dte_debit_note_drafts.sql:19)
- dte_debit_note_drafts → dte_original_verifications (database/057_dte_debit_note_drafts.sql:20)
- dte_debit_note_drafts → users (database/057_dte_debit_note_drafts.sql:21)
- dte_nd_attempts → dte_debit_note_drafts (database/067_dte_nd_attempts.sql:29)

## Triggers declarados

