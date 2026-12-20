# dte_retry_decisions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_retry_decisions | C | backend/private/dte_retry_requests.php | 74 |
| dte_retry_decisions | R | backend/private/dte_attempt_history.php | 36 |
| dte_retry_decisions | R | backend/private/dte_retry_requests.php | 27 |
| dte_retry_decisions | R | backend/private/dte_retry_requests.php | 65 |
| dte_retry_decisions | R | backend/private/dte_retry_requests.php | 69 |

## Rutas candidatas


## Relaciones históricas de migraciones

- dte_retry_decisions → businesses (database/076_dte_retry_requests.sql:35)
- dte_retry_decisions → dte_retry_requests (database/076_dte_retry_requests.sql:36)
- dte_retry_decisions → users (database/076_dte_retry_requests.sql:37)

## Triggers declarados

