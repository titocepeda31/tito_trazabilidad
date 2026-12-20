# sessions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| sessions | C | backend/public/index.php | 200 |
| sessions | D | backend/private/access_roles.php | 157 |
| sessions | D | backend/private/access_roles.php | 180 |
| sessions | D | backend/private/pilot_completion.php | 32 |
| sessions | D | backend/private/users_sales.php | 178 |
| sessions | D | backend/private/warehouses.php | 427 |
| sessions | D | backend/public/index.php | 221 |
| sessions | R | backend/private/access_roles.php | 120 |
| sessions | R | backend/private/http.php | 26 |
| sessions | R | backend/private/platform.php | 141 |

## Rutas candidatas

- [POST /account/password](../procesos/pilot_completion-post-account-password-10.md)
- [POST /auth/login](../procesos/index-post-auth-login-173.md)
- [POST /auth/logout](../procesos/index-post-auth-logout-219.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.
