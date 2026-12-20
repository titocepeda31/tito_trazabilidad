# dte_attempt_reviews

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_attempt_reviews | C | backend/private/dte_attempt_reviews.php | 97 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 34 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 49 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 86 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 93 |
| dte_attempt_reviews | R | backend/private/dte_attempt_reviews.php | 94 |
| dte_attempt_reviews | R | backend/private/dte_retry_requests.php | 17 |
| dte_attempt_reviews | R | backend/private/dte_retry_requests.php | 19 |
| dte_attempt_reviews | R | backend/private/dte_review_associations.php | 27 |
| dte_attempt_reviews | R | backend/private/dte_review_folio_checks.php | 15 |
| dte_attempt_reviews | R | backend/private/dte_review_folio_checks.php | 18 |

## Rutas candidatas

- [GET /dte/reviews](../procesos/dte_attempt_reviews-get-dte-reviews-52.md)

## Relaciones históricas de migraciones

- dte_attempt_reviews → businesses (database/073_dte_attempt_reviews.sql:21)
- dte_attempt_reviews → dte_attempt_reviews (database/073_dte_attempt_reviews.sql:22)
- dte_attempt_reviews → users (database/073_dte_attempt_reviews.sql:23)
- dte_retry_requests → dte_attempt_reviews (database/076_dte_retry_requests.sql:20)
- dte_review_folio_checks → dte_attempt_reviews (database/074_dte_review_folio_checks.sql:20)

## Triggers declarados

