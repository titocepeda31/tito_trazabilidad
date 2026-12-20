# credit_cheque_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| credit_cheque_events | C | backend/private/credit_cheques.php | 40 |
| credit_cheque_events | R | backend/private/credit_cheques.php | 33 |
| credit_cheque_events | R | backend/private/credit_cheques.php | 61 |

## Rutas candidatas

- [POST /credit/cheques](../procesos/credit_cheques-post-credit-cheques-63.md)

## Relaciones históricas de migraciones

- credit_cheque_events → businesses (database/098_credit_cheques.sql:41)
- credit_cheque_events → credit_cheques (database/098_credit_cheques.sql:42)
- credit_cheque_events → users (database/098_credit_cheques.sql:43)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/098_credit_cheques.sql | 28 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/098_credit_cheques.sql | 28 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 29 | condicional/candidato |
| CREATE | COLUMN | cheque_id | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 30 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/098_credit_cheques.sql | 31 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/098_credit_cheques.sql | 32 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/098_credit_cheques.sql | 33 | condicional/candidato |
| CREATE | COLUMN | previous_status | VARCHAR(16); NULL | database/098_credit_cheques.sql | 34 | condicional/candidato |
| CREATE | COLUMN | new_status | VARCHAR(16); NOT NULL | database/098_credit_cheques.sql | 35 | condicional/candidato |
| CREATE | COLUMN | reference | VARCHAR(120); NULL | database/098_credit_cheques.sql | 36 | condicional/candidato |
| CREATE | COLUMN | reason | VARCHAR(250); NULL | database/098_credit_cheques.sql | 37 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/098_credit_cheques.sql | 38 | condicional/candidato |
| CREATE | UNIQUE | uq_cheque_event_request | (business_id, request_id) | database/098_credit_cheques.sql | 39 | condicional/candidato |
| CREATE | KEY | idx_cheque_event_history | (business_id, cheque_id, id) | database/098_credit_cheques.sql | 40 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (business_id) → businesses(id) | database/098_credit_cheques.sql | 41 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (cheque_id) → credit_cheques(id) | database/098_credit_cheques.sql | 42 | condicional/candidato |
| CREATE | FOREIGN | sin nombre | (actor_id) → users(id) | database/098_credit_cheques.sql | 43 | condicional/candidato |
