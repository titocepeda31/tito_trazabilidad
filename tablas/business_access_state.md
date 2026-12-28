# business_access_state

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| business_access_state | C/U | backend/private/platform.php | 137 |
| business_access_state | R | backend/private/db_manager.php | 72 |
| business_access_state | R | backend/private/platform.php | 65 |
| business_access_state | R | backend/private/platform.php | 135 |
| business_access_state | R | backend/public/index.php | 197 |

## Rutas candidatas

- [GET /platform/businesses](../procesos/platform-get-platform-businesses-60.md)
- [POST /auth/login](../procesos/index-post-auth-login-178.md)

## Relaciones históricas de migraciones

- business_access_state → businesses (database/003_business_access.sql:9)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/003_business_access.sql | 5 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id) | database/003_business_access.sql | 5 | condicional/candidato |
| CREATE | COLUMN | is_active | TINYINT(1); NOT NULL; DEFAULT declarado | database/003_business_access.sql | 6 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL; DEFAULT declarado | database/003_business_access.sql | 7 | condicional/candidato |
| CREATE | COLUMN | updated_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/003_business_access.sql | 8 | condicional/candidato |
| CREATE | FOREIGN | fk_platform_access_business | (business_id) → businesses(id) | database/003_business_access.sql | 9 | condicional/candidato |
