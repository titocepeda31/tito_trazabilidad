# dte_review_folio_checks

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_review_folio_checks | C | backend/private/dte_review_folio_checks.php | 66 |
| dte_review_folio_checks | R | backend/private/dte_retry_requests.php | 19 |
| dte_review_folio_checks | R | backend/private/dte_review_associations.php | 25 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 35 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 43 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 52 |
| dte_review_folio_checks | R | backend/private/dte_review_folio_checks.php | 63 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_review_associations → dte_review_folio_checks (database/075_dte_review_associations.sql:23)
- dte_review_folio_checks → businesses (database/074_dte_review_folio_checks.sql:19)
- dte_review_folio_checks → dte_attempt_reviews (database/074_dte_review_folio_checks.sql:20)
- dte_review_folio_checks → users (database/074_dte_review_folio_checks.sql:21)

## Triggers declarados

