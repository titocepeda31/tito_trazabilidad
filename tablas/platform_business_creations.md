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


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/002_platform.sql | 10 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id) | database/002_platform.sql | 10 | condicional/candidato |
| CREATE | COLUMN | admin_user_id | BIGINT UNSIGNED; NOT NULL | database/002_platform.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/002_platform.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | fk_platform_created_business | (business_id) → businesses(id) | database/002_platform.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | fk_platform_created_user | (admin_user_id) → users(id) | database/002_platform.sql | 14 | condicional/candidato |
