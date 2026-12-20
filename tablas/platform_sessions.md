# platform_sessions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| platform_sessions | C | backend/private/platform.php | 51 |
| platform_sessions | D | backend/private/platform.php | 49 |
| platform_sessions | D | backend/private/platform.php | 57 |
| platform_sessions | R | backend/private/platform.php | 23 |

## Rutas candidatas

- [GET /platform/businesses](../procesos/platform-get-platform-businesses-60.md)
- [POST /platform/businesses](../procesos/platform-post-platform-businesses-68.md)
- [POST /platform/login](../procesos/platform-post-platform-login-41.md)
- [POST /platform/logout](../procesos/platform-post-platform-logout-55.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | token_hash | CHAR(64); NOT NULL | database/002_platform.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (token_hash) | database/002_platform.sql | 4 | condicional/candidato |
| CREATE | COLUMN | key_fingerprint | CHAR(64); NOT NULL | database/002_platform.sql | 5 | condicional/candidato |
| CREATE | COLUMN | expires_at | DATETIME; NOT NULL | database/002_platform.sql | 6 | condicional/candidato |
| CREATE | KEY | idx_platform_expiry | (expires_at) | database/002_platform.sql | 7 | condicional/candidato |
