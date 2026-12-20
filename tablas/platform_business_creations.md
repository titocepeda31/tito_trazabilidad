# platform_business_creations

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| platform_business_creations | C | backend/private/platform.php | 96 |

## Rutas candidatas

- [POST /platform/businesses](../procesos/platform-post-platform-businesses-68.md)

## Relaciones históricas de migraciones

- platform_business_creations → businesses (database/002_platform.sql:13)
- platform_business_creations → users (database/002_platform.sql:14)

## Triggers declarados

