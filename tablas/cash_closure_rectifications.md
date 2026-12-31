# cash_closure_rectifications

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_closure_rectifications | C | backend/private/cash_register.php | 693 |
| cash_closure_rectifications | R | backend/private/cash_register.php | 233 |
| cash_closure_rectifications | R | backend/private/cash_register.php | 682 |
| cash_closure_rectifications | R | backend/private/cash_register.php | 688 |

## Rutas candidatas


## Relaciones históricas de migraciones

- cash_closure_rectifications → businesses (database/116_cash_closure_rectifications.sql:17)
- cash_closure_rectifications → cash_sessions (database/116_cash_closure_rectifications.sql:18)
- cash_closure_rectifications → users (database/116_cash_closure_rectifications.sql:19)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/116_cash_closure_rectifications.sql | 3 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/116_cash_closure_rectifications.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/116_cash_closure_rectifications.sql | 4 | condicional/candidato |
| CREATE | COLUMN | cash_session_id | BIGINT UNSIGNED; NOT NULL | database/116_cash_closure_rectifications.sql | 5 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/116_cash_closure_rectifications.sql | 6 | condicional/candidato |
| CREATE | COLUMN | previous_rectification_id | BIGINT UNSIGNED; NOT NULL; DEFAULT declarado | database/116_cash_closure_rectifications.sql | 7 | condicional/candidato |
| CREATE | COLUMN | previous_counted_clp | BIGINT UNSIGNED; NOT NULL | database/116_cash_closure_rectifications.sql | 8 | condicional/candidato |
| CREATE | COLUMN | new_counted_clp | BIGINT UNSIGNED; NOT NULL | database/116_cash_closure_rectifications.sql | 9 | condicional/candidato |
| CREATE | COLUMN | expected_clp | BIGINT; NOT NULL | database/116_cash_closure_rectifications.sql | 10 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/116_cash_closure_rectifications.sql | 11 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/116_cash_closure_rectifications.sql | 12 | condicional/candidato |
| CREATE | COLUMN | actor_email | VARCHAR(190); NOT NULL | database/116_cash_closure_rectifications.sql | 13 | condicional/candidato |
| CREATE | COLUMN | created_at | DATETIME; NOT NULL; DEFAULT declarado | database/116_cash_closure_rectifications.sql | 14 | condicional/candidato |
| CREATE | UNIQUE | uq_cash_rectification_request | (business_id, request_id) | database/116_cash_closure_rectifications.sql | 15 | condicional/candidato |
| CREATE | KEY | idx_cash_rectification_session | (business_id, cash_session_id, id) | database/116_cash_closure_rectifications.sql | 16 | condicional/candidato |
| CREATE | FOREIGN | fk_cash_rectification_business | (business_id) → businesses(id) | database/116_cash_closure_rectifications.sql | 17 | condicional/candidato |
| CREATE | FOREIGN | fk_cash_rectification_session | (cash_session_id) → cash_sessions(id) | database/116_cash_closure_rectifications.sql | 18 | condicional/candidato |
| CREATE | FOREIGN | fk_cash_rectification_actor | (created_by) → users(id) | database/116_cash_closure_rectifications.sql | 19 | condicional/candidato |
