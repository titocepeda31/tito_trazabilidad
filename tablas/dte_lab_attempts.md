# dte_lab_attempts

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| dte_lab_attempts | C | backend/private/dte_lab.php | 139 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 16 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 99 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 129 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 135 |
| dte_lab_attempts | R | backend/private/dte_lab.php | 176 |
| dte_lab_attempts | R | backend/private/dte_lookup.php | 67 |
| dte_lab_attempts | U | backend/private/dte_lab.php | 143 |
| dte_lab_attempts | U | backend/private/dte_lab.php | 158 |
| dte_lab_attempts | U | backend/private/dte_lab.php | 178 |

## Rutas candidatas

- [GET /dte/lab](../procesos/dte_lab-get-dte-lab-114.md)
- [GET /dte/sandbox/lookup](../procesos/dte_lookup-get-dte-sandbox-lookup-63.md)
- [POST /dte/lab/emit](../procesos/dte_lab-post-dte-lab-emit-124.md)
- [POST /dte/lab/preview](../procesos/dte_lab-post-dte-lab-preview-118.md)

## Relaciones históricas de migraciones

- dte_lab_attempts → businesses (database/072_dte_lab.sql:31)
- dte_lab_attempts → dte_lab_attempts (database/072_dte_lab.sql:33)
- dte_lab_attempts → users (database/072_dte_lab.sql:32)
- dte_lab_queries → dte_lab_attempts (database/072_dte_lab.sql:46)

## Triggers declarados

