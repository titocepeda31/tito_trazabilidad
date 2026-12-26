# credit_sale_approvals

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_sale_approvals | C | backend/private/habitual_credit.php | 375 |
| credit_sale_approvals | C | backend/private/quotes.php | 737 |
| credit_sale_approvals | R | backend/private/credit_approvals.php | 17 |
| credit_sale_approvals | R | backend/private/credit_approvals.php | 35 |
| credit_sale_approvals | R | backend/private/credit_approvals.php | 49 |
| credit_sale_approvals | U | backend/private/credit_approvals.php | 55 |
| credit_sale_approvals | U | backend/private/credit_approvals.php | 63 |
| credit_sale_approvals | U | backend/private/habitual_credit.php | 409 |
| credit_sale_approvals | U | backend/private/quotes.php | 808 |

## Rutas candidatas

- [GET /credit/approvals](../procesos/credit_approvals-get-credit-approvals-33.md)
- [GET /credit/approvals/mine/{rid}](../procesos/credit_approvals-get-credit-approvals-mine-rid-39.md)
- [POST /credit/approvals/mine/{rid}/cancel](../procesos/credit_approvals-post-credit-approvals-mine-rid-cancel-59.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)

## Relaciones históricas de migraciones

- credit_sale_approvals → businesses (database/092_credit_sale_approvals.sql:24)
- credit_sale_approvals → habitual_clients (database/092_credit_sale_approvals.sql:26)
- credit_sale_approvals → sales (database/092_credit_sale_approvals.sql:28)
- credit_sale_approvals → users (database/092_credit_sale_approvals.sql:25)
- credit_sale_approvals → users (database/092_credit_sale_approvals.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/092_credit_sale_approvals.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/092_credit_sale_approvals.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/092_credit_sale_approvals.sql | 5 | condicional/candidato |
| CREATE | COLUMN | cashier_id | BIGINT UNSIGNED; NOT NULL | database/092_credit_sale_approvals.sql | 6 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/092_credit_sale_approvals.sql | 7 | condicional/candidato |
| CREATE | COLUMN | warehouse_id | BIGINT UNSIGNED; NOT NULL | database/092_credit_sale_approvals.sql | 8 | condicional/candidato |
| CREATE | COLUMN | cash_session_id | BIGINT UNSIGNED; NOT NULL | database/092_credit_sale_approvals.sql | 9 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/092_credit_sale_approvals.sql | 10 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/092_credit_sale_approvals.sql | 11 | condicional/candidato |
| CREATE | COLUMN | snapshot_json | TEXT; NOT NULL | database/092_credit_sale_approvals.sql | 12 | condicional/candidato |
| CREATE | COLUMN | status | VARCHAR(16); NOT NULL; DEFAULT declarado | database/092_credit_sale_approvals.sql | 13 | condicional/candidato |
| CREATE | COLUMN | requested_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/092_credit_sale_approvals.sql | 14 | condicional/candidato |
| CREATE | COLUMN | expires_at | DATETIME; NOT NULL | database/092_credit_sale_approvals.sql | 15 | condicional/candidato |
| CREATE | COLUMN | decided_by | BIGINT UNSIGNED; NULL | database/092_credit_sale_approvals.sql | 16 | condicional/candidato |
| CREATE | COLUMN | decided_at | DATETIME; NULL | database/092_credit_sale_approvals.sql | 17 | condicional/candidato |
| CREATE | COLUMN | decision_reason | VARCHAR(250); NULL | database/092_credit_sale_approvals.sql | 18 | condicional/candidato |
| CREATE | COLUMN | used_sale_id | BIGINT UNSIGNED; NULL | database/092_credit_sale_approvals.sql | 19 | condicional/candidato |
| CREATE | COLUMN | used_at | DATETIME; NULL | database/092_credit_sale_approvals.sql | 20 | condicional/candidato |
| CREATE | UNIQUE | uq_credit_approval_request | (business_id, request_id) | database/092_credit_sale_approvals.sql | 21 | condicional/candidato |
| CREATE | UNIQUE | uq_credit_approval_sale | (used_sale_id) | database/092_credit_sale_approvals.sql | 22 | condicional/candidato |
| CREATE | KEY | idx_credit_approval_queue | (business_id, status, expires_at, id) | database/092_credit_sale_approvals.sql | 23 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/092_credit_sale_approvals.sql | 24 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (cashier_id) → users(id) | database/092_credit_sale_approvals.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (client_id) → habitual_clients(id) | database/092_credit_sale_approvals.sql | 26 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (decided_by) → users(id) | database/092_credit_sale_approvals.sql | 27 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (used_sale_id) → sales(id) | database/092_credit_sale_approvals.sql | 28 | condicional/candidato |
