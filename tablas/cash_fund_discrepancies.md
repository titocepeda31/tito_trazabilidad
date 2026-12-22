# cash_fund_discrepancies

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| cash_fund_discrepancies | C | backend/private/cash_register.php | 452 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 231 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 420 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 438 |
| cash_fund_discrepancies | R | backend/private/cash_register.php | 469 |
| cash_fund_discrepancies | U | backend/private/cash_register.php | 479 |

## Rutas candidatas

- [GET /cash/fund-discrepancies](../procesos/cash_register-get-cash-fund-discrepancies-415.md)
- [POST /cash/fund-discrepancies](../procesos/cash_register-post-cash-fund-discrepancies-424.md)
- [POST /cash/sessions/open](../procesos/cash_register-post-cash-sessions-open-484.md)

## Relaciones históricas de migraciones

- cash_fund_discrepancies → businesses (database/108_cash_fund_discrepancies.sql:23)
- cash_fund_discrepancies → cash_drawers (database/108_cash_fund_discrepancies.sql:24)
- cash_fund_discrepancies → users (database/108_cash_fund_discrepancies.sql:25)
- cash_fund_discrepancies → users (database/108_cash_fund_discrepancies.sql:26)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/108_cash_fund_discrepancies.sql | 3 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/108_cash_fund_discrepancies.sql | 4 | condicional/candidato |
| CREATE | COLUMN | drawer_id | BIGINT UNSIGNED; NOT NULL | database/108_cash_fund_discrepancies.sql | 5 | condicional/candidato |
| CREATE | COLUMN | reported_by | BIGINT UNSIGNED; NOT NULL | database/108_cash_fund_discrepancies.sql | 6 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/108_cash_fund_discrepancies.sql | 7 | condicional/candidato |
| CREATE | COLUMN | authorized_clp | BIGINT UNSIGNED; NOT NULL | database/108_cash_fund_discrepancies.sql | 8 | condicional/candidato |
| CREATE | COLUMN | received_clp | BIGINT UNSIGNED; NOT NULL | database/108_cash_fund_discrepancies.sql | 9 | condicional/candidato |
| CREATE | COLUMN | fund_set_at | DATETIME; NOT NULL | database/108_cash_fund_discrepancies.sql | 10 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NOT NULL | database/108_cash_fund_discrepancies.sql | 11 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/108_cash_fund_discrepancies.sql | 12 | condicional/candidato |
| CREATE | COLUMN | created_at | DATETIME; NOT NULL; DEFAULT declarado | database/108_cash_fund_discrepancies.sql | 13 | condicional/candidato |
| CREATE | COLUMN | resolved_by | BIGINT UNSIGNED; NULL | database/108_cash_fund_discrepancies.sql | 14 | condicional/candidato |
| CREATE | COLUMN | resolved_at | DATETIME; NULL | database/108_cash_fund_discrepancies.sql | 15 | condicional/candidato |
| CREATE | COLUMN | resolution_note | VARCHAR(250); NULL | database/108_cash_fund_discrepancies.sql | 16 | condicional/candidato |
| CREATE | COLUMN | resolved_fund_clp | BIGINT UNSIGNED; NULL | database/108_cash_fund_discrepancies.sql | 17 | condicional/candidato |
| CREATE | COLUMN | resolved_fund_set_at | DATETIME; NULL | database/108_cash_fund_discrepancies.sql | 18 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/108_cash_fund_discrepancies.sql | 19 | condicional/candidato |
| CREATE | UNIQUE | uq_cash_discrepancy_request | (business_id, request_id) | database/108_cash_fund_discrepancies.sql | 20 | condicional/candidato |
| CREATE | KEY | idx_cash_discrepancy_drawer | (business_id, drawer_id, status) | database/108_cash_fund_discrepancies.sql | 21 | condicional/candidato |
| CREATE | KEY | idx_cash_discrepancy_status | (business_id, status, id) | database/108_cash_fund_discrepancies.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | fk_cash_discrepancy_business | (business_id) → businesses(id) | database/108_cash_fund_discrepancies.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | fk_cash_discrepancy_drawer | (drawer_id) → cash_drawers(id) | database/108_cash_fund_discrepancies.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | fk_cash_discrepancy_reporter | (reported_by) → users(id) | database/108_cash_fund_discrepancies.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | fk_cash_discrepancy_resolver | (resolved_by) → users(id) | database/108_cash_fund_discrepancies.sql | 26 | condicional/candidato |
