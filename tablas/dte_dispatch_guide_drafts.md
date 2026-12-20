# dte_dispatch_guide_drafts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_dispatch_guide_drafts | C | backend/private/dte_dispatch_guides.php | 88 |
| dte_dispatch_guide_drafts | R | backend/private/dte_commercial_mail.php | 32 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 55 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 65 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 71 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 86 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 97 |
| dte_dispatch_guide_drafts | R | backend/private/dte_dispatch_guides.php | 99 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_emission.php | 61 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_emission.php | 88 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_emission.php | 99 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 60 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 80 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 87 |
| dte_dispatch_guide_drafts | R | backend/private/dte_guide_reconciliation.php | 107 |
| dte_dispatch_guide_drafts | U | backend/private/dte_dispatch_guides.php | 100 |

## Rutas candidatas

- [GET /dte/dispatch-guides](../procesos/dte_dispatch_guides-get-dte-dispatch-guides-62.md)

## Relaciones históricas de migraciones

- dte_dispatch_guide_drafts → businesses (database/058_dte_dispatch_guide_drafts.sql:26)
- dte_dispatch_guide_drafts → dte_config_versions (database/058_dte_dispatch_guide_drafts.sql:29)
- dte_dispatch_guide_drafts → quote_dispatches (database/058_dte_dispatch_guide_drafts.sql:27)
- dte_dispatch_guide_drafts → sales (database/058_dte_dispatch_guide_drafts.sql:28)
- dte_dispatch_guide_drafts → users (database/058_dte_dispatch_guide_drafts.sql:30)
- dte_dispatch_guide_drafts → users (database/058_dte_dispatch_guide_drafts.sql:31)
- dte_guide_attempts → dte_dispatch_guide_drafts (database/069_dte_guide_attempts.sql:31)

## Triggers declarados

