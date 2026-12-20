# dte_credit_note_discards

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_credit_note_discards | C | backend/private/dte_nc_discards.php | 45 |
| dte_credit_note_discards | R | backend/private/dte_credit_notes.php | 72 |
| dte_credit_note_discards | R | backend/private/dte_nc_discards.php | 36 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_credit_note_discards → businesses (database/056_dte_credit_note_discards.sql:27)
- dte_credit_note_discards → dte_credit_note_drafts (database/056_dte_credit_note_discards.sql:26)
- dte_credit_note_discards → dte_original_documents (database/056_dte_credit_note_discards.sql:28)
- dte_credit_note_discards → users (database/056_dte_credit_note_discards.sql:29)

## Triggers declarados

