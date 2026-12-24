# seller_commission_history

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| seller_commission_history | C | backend/private/users_sales.php | 74 |
| seller_commission_history | R | backend/private/users_sales.php | 46 |
| seller_commission_history | R | backend/private/users_sales.php | 56 |
| seller_commission_history | R | backend/private/users_sales.php | 69 |
| seller_commission_history | R | backend/private/users_sales.php | 106 |

## Rutas candidatas

- [GET /users/commissions](../procesos/users_sales-get-users-commissions-44.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-310.md)

## Relaciones históricas de migraciones

- sale_commission_snapshots → seller_commission_history (database/087_sale_commission_snapshots.sql:20)
- seller_commission_history → businesses (database/086_seller_commission_history.sql:15)
- seller_commission_history → users (database/086_seller_commission_history.sql:16)
- seller_commission_history → users (database/086_seller_commission_history.sql:17)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/086_seller_commission_history.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/086_seller_commission_history.sql | 5 | condicional/candidato |
| CREATE | COLUMN | seller_id | BIGINT UNSIGNED; NOT NULL | database/086_seller_commission_history.sql | 6 | condicional/candidato |
| CREATE | COLUMN | previous_bps | SMALLINT UNSIGNED; NULL | database/086_seller_commission_history.sql | 7 | condicional/candidato |
| CREATE | COLUMN | new_bps | SMALLINT UNSIGNED; NOT NULL | database/086_seller_commission_history.sql | 8 | condicional/candidato |
| CREATE | COLUMN | changed_by | BIGINT UNSIGNED; NOT NULL | database/086_seller_commission_history.sql | 9 | condicional/candidato |
| CREATE | COLUMN | actor_email | VARCHAR(254); NOT NULL | database/086_seller_commission_history.sql | 10 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/086_seller_commission_history.sql | 11 | condicional/candidato |
| CREATE | COLUMN | changed_at | DATETIME; NOT NULL; DEFAULT declarado | database/086_seller_commission_history.sql | 12 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/086_seller_commission_history.sql | 13 | condicional/candidato |
| CREATE | KEY | idx_seller_commission | (business_id, seller_id, id) | database/086_seller_commission_history.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | fk_seller_commission_business | (business_id) → businesses(id) | database/086_seller_commission_history.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_seller_commission_user | (seller_id) → users(id) | database/086_seller_commission_history.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_seller_commission_actor | (changed_by) → users(id) | database/086_seller_commission_history.sql | 17 | condicional/candidato |
| CREATE | CHECK | chk_seller_commission_new | expresión omitida; consultar migración | database/086_seller_commission_history.sql | 18 | condicional/candidato |
| CREATE | CHECK | chk_seller_commission_previous | expresión omitida; consultar migración | database/086_seller_commission_history.sql | 19 | condicional/candidato |
