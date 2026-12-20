# dte_retry_requests

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_retry_requests | C | backend/private/dte_retry_requests.php | 53 |
| dte_retry_requests | R | backend/private/dte_attempt_history.php | 36 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 27 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 48 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 52 |
| dte_retry_requests | R | backend/private/dte_retry_requests.php | 67 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_retry_decisions → dte_retry_requests (database/076_dte_retry_requests.sql:36)
- dte_retry_requests → businesses (database/076_dte_retry_requests.sql:19)
- dte_retry_requests → dte_attempt_reviews (database/076_dte_retry_requests.sql:20)
- dte_retry_requests → users (database/076_dte_retry_requests.sql:21)

## Triggers declarados

