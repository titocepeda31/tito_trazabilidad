# cash_drawer_fund_history

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_drawer_fund_history | C | backend/private/cash_register.php | 54 |
| cash_drawer_fund_history | R | backend/private/cash_register.php | 345 |

## Rutas candidatas

- [POST /cash/drawers](../procesos/cash_register-post-cash-drawers-298.md)

## Relaciones históricas de migraciones

- cash_drawer_fund_history → businesses (database/085_cash_drawer_fund_history.sql:15)
- cash_drawer_fund_history → cash_drawers (database/085_cash_drawer_fund_history.sql:16)
- cash_drawer_fund_history → users (database/085_cash_drawer_fund_history.sql:17)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/085_cash_drawer_fund_history.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/085_cash_drawer_fund_history.sql | 5 | condicional/candidato |
| CREATE | COLUMN | drawer_id | BIGINT UNSIGNED; NOT NULL | database/085_cash_drawer_fund_history.sql | 6 | condicional/candidato |
| CREATE | COLUMN | previous_clp | BIGINT UNSIGNED; NULL | database/085_cash_drawer_fund_history.sql | 7 | condicional/candidato |
| CREATE | COLUMN | new_clp | BIGINT UNSIGNED; NOT NULL | database/085_cash_drawer_fund_history.sql | 8 | condicional/candidato |
| CREATE | COLUMN | changed_by | BIGINT UNSIGNED; NOT NULL | database/085_cash_drawer_fund_history.sql | 9 | condicional/candidato |
| CREATE | COLUMN | actor_email | VARCHAR(254); NOT NULL | database/085_cash_drawer_fund_history.sql | 10 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/085_cash_drawer_fund_history.sql | 11 | condicional/candidato |
| CREATE | COLUMN | changed_at | DATETIME; NOT NULL; DEFAULT declarado | database/085_cash_drawer_fund_history.sql | 12 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/085_cash_drawer_fund_history.sql | 13 | condicional/candidato |
| CREATE | KEY | idx_fund_history_drawer | (business_id, drawer_id, id) | database/085_cash_drawer_fund_history.sql | 14 | condicional/candidato |
| CREATE | FOREIGN | fk_fund_history_business | (business_id) → businesses(id) | database/085_cash_drawer_fund_history.sql | 15 | condicional/candidato |
| CREATE | FOREIGN | fk_fund_history_drawer | (drawer_id) → cash_drawers(id) | database/085_cash_drawer_fund_history.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_fund_history_actor | (changed_by) → users(id) | database/085_cash_drawer_fund_history.sql | 17 | condicional/candidato |
