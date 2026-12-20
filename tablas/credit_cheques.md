# credit_cheques

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_cheques | C | backend/private/credit_cheques.php | 77 |
| credit_cheques | R | backend/private/credit_cheques.php | 60 |
| credit_cheques | R | backend/private/credit_cheques.php | 74 |
| credit_cheques | R | backend/private/credit_cheques.php | 76 |
| credit_cheques | R | backend/private/credit_cheques.php | 89 |
| credit_cheques | R | backend/private/credit_cheques.php | 119 |
| credit_cheques | U | backend/private/credit_cheques.php | 132 |

## Rutas candidatas

- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)

## Relaciones históricas de migraciones

- credit_cheque_collections → credit_cheques (database/099_credit_cheque_collections.sql:12)
- credit_cheque_events → credit_cheques (database/098_credit_cheques.sql:42)
- credit_cheques → businesses (database/098_credit_cheques.sql:20)
- credit_cheques → credit_accounts (database/098_credit_cheques.sql:21)
- credit_cheques → habitual_clients (database/098_credit_cheques.sql:22)
- credit_cheques → users (database/098_credit_cheques.sql:23)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/098_credit_cheques.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/098_credit_cheques.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 5 | condicional/candidato |
| CREATE | COLUMN | account_id | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 6 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 7 | condicional/candidato |
| CREATE | COLUMN | bank_name | VARCHAR(80); NOT NULL | database/098_credit_cheques.sql | 8 | condicional/candidato |
| CREATE | COLUMN | cheque_number | VARCHAR(60); NOT NULL | database/098_credit_cheques.sql | 9 | condicional/candidato |
| CREATE | COLUMN | amount_clp | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 10 | condicional/candidato |
| CREATE | COLUMN | cheque_on | DATE; NOT NULL | database/098_credit_cheques.sql | 11 | condicional/candidato |
| CREATE | COLUMN | received_on | DATE; NOT NULL | database/098_credit_cheques.sql | 12 | condicional/candidato |
| CREATE | COLUMN | expected_collection_on | DATE; NOT NULL | database/098_credit_cheques.sql | 13 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/098_credit_cheques.sql | 14 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 15 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/098_credit_cheques.sql | 16 | condicional/candidato |
| CREATE | UNIQUE | uq_cheque_identity | (business_id, client_id, bank_name, cheque_number) | database/098_credit_cheques.sql | 17 | condicional/candidato |
| CREATE | KEY | idx_cheque_due | (business_id, status, expected_collection_on) | database/098_credit_cheques.sql | 18 | condicional/candidato |
| CREATE | KEY | idx_cheque_account | (business_id, account_id, status) | database/098_credit_cheques.sql | 19 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/098_credit_cheques.sql | 20 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (account_id) → credit_accounts(id) | database/098_credit_cheques.sql | 21 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (client_id) → habitual_clients(id) | database/098_credit_cheques.sql | 22 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (created_by) → users(id) | database/098_credit_cheques.sql | 23 | condicional/candidato |
| CREATE | CHECK | sin nombre | expresión omitida; consultar migración | database/098_credit_cheques.sql | 24 | condicional/candidato |
