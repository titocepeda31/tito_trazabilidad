# business_access_state

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_access_state | C/U | backend/private/platform.php | 137 |
| business_access_state | R | backend/private/http.php | 26 |
| business_access_state | R | backend/private/platform.php | 65 |
| business_access_state | R | backend/private/platform.php | 135 |
| business_access_state | R | backend/public/index.php | 192 |

## Rutas candidatas

- [GET /platform/businesses](../procesos/platform-get-platform-businesses-60.md)
- [POST /auth/login](../procesos/index-post-auth-login-173.md)

## Relaciones históricas de migraciones

- business_access_state → businesses (database/003_business_access.sql:9)

## Triggers declarados

