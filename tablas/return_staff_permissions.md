# return_staff_permissions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| return_staff_permissions | C | backend/private/users_sales.php | 150 |
| return_staff_permissions | C/U | backend/private/return_authorizations.php | 74 |
| return_staff_permissions | R | backend/private/return_authorizations.php | 20 |
| return_staff_permissions | R | backend/private/return_authorizations.php | 73 |

## Rutas candidatas

- [GET /account/staff-permissions](../procesos/delegated_permissions-get-account-staff-permissions-41.md)
- [GET /returns/requests](../procesos/return_authorizations-get-returns-requests-78.md)
- [GET /staff/permissions](../procesos/delegated_permissions-get-staff-permissions-47.md)
- [POST /users](../procesos/users_sales-post-users-124.md)

## Relaciones históricas de migraciones

- return_staff_permissions → businesses (database/109_return_authorizations.sql:13)
- return_staff_permissions → users (database/109_return_authorizations.sql:14)
- return_staff_permissions → users (database/109_return_authorizations.sql:15)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 4 | condicional/candidato |
| CREATE | COLUMN | user_id | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 5 | condicional/candidato |
| CREATE | COLUMN | can_return_without_approval | TINYINT(1); NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 6 | condicional/candidato |
| CREATE | COLUMN | can_approve_returns | TINYINT(1); NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 7 | condicional/candidato |
| CREATE | COLUMN | can_approve_cancellations | TINYINT(1); NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 8 | condicional/candidato |
| CREATE | COLUMN | can_cancel_without_approval | TINYINT(1); NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 9 | condicional/candidato |
| CREATE | COLUMN | updated_by | BIGINT UNSIGNED; NOT NULL | database/109_return_authorizations.sql | 10 | condicional/candidato |
| CREATE | COLUMN | updated_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/109_return_authorizations.sql | 11 | condicional/candidato |
| CREATE | PRIMARY | primary | (business_id, user_id) | database/109_return_authorizations.sql | 12 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/109_return_authorizations.sql | 13 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (user_id) → users(id) | database/109_return_authorizations.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (updated_by) → users(id) | database/109_return_authorizations.sql | 15 | condicional/candidato |
