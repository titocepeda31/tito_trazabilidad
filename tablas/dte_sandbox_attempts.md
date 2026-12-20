# dte_sandbox_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_sandbox_attempts | C | backend/private/dte_sandbox.php | 104 |
| dte_sandbox_attempts | R | backend/private/dte_lookup.php | 66 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 72 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 87 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 98 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox.php | 100 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_files.php | 13 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 67 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 77 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 86 |
| dte_sandbox_attempts | R | backend/private/dte_sandbox_recovery.php | 93 |
| dte_sandbox_attempts | U | backend/private/dte_sandbox.php | 109 |
| dte_sandbox_attempts | U | backend/private/dte_sandbox_recovery.php | 96 |

## Rutas candidatas

- [GET /dte/sandbox/attempts](../procesos/dte_sandbox-get-dte-sandbox-attempts-75.md)
- [GET /dte/sandbox/lookup](../procesos/dte_lookup-get-dte-sandbox-lookup-63.md)
- [POST /dte/sandbox/attempts](../procesos/dte_sandbox-post-dte-sandbox-attempts-80.md)

## Relaciones históricas de migraciones

- dte_sandbox_attempts → businesses (database/050_dte_sandbox_attempts.sql:24)
- dte_sandbox_attempts → users (database/050_dte_sandbox_attempts.sql:25)
- dte_sandbox_files → dte_sandbox_attempts (database/059_dte_sandbox_files.sql:16)
- dte_sandbox_mail → dte_sandbox_attempts (database/060_dte_sandbox_mail.sql:20)
- dte_sandbox_queries → dte_sandbox_attempts (database/051_dte_sandbox_queries.sql:14)

## Triggers declarados

