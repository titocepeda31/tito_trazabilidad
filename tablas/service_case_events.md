# service_case_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| service_case_events | C | backend/private/service_cases.php | 208 |
| service_case_events | C | backend/private/service_cases.php | 302 |
| service_case_events | C | backend/private/service_cases.php | 325 |
| service_case_events | R | backend/private/service_cases.php | 284 |
| service_case_events | R | backend/private/service_cases.php | 312 |
| service_case_events | R | backend/private/traceability.php | 29 |

## Rutas candidatas

- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)

## Relaciones históricas de migraciones

- service_case_events → service_cases (database/026_service_cases.sql:71)
- service_case_events → users (database/026_service_cases.sql:73)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/026_service_cases.sql | 56 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/026_service_cases.sql | 56 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 57 | condicional/candidato |
| CREATE | COLUMN | case_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 58 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 59 | condicional/candidato |
| CREATE | COLUMN | from_status | VARCHAR(24); NULL | database/026_service_cases.sql | 60 | condicional/candidato |
| CREATE | COLUMN | to_status | VARCHAR(24); NOT NULL | database/026_service_cases.sql | 61 | condicional/candidato |
| CREATE | COLUMN | custody | ENUM(valores omitidos); NOT NULL | database/026_service_cases.sql | 62 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(1000); NOT NULL | database/026_service_cases.sql | 63 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NULL | database/026_service_cases.sql | 64 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/026_service_cases.sql | 65 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/026_service_cases.sql | 66 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/026_service_cases.sql | 67 | condicional/candidato |
| CREATE | UNIQUE | uq_service_event_request | (business_id, request_id) | database/026_service_cases.sql | 68 | condicional/candidato |
| CREATE | KEY | idx_service_event_case | (business_id, case_id, id) | database/026_service_cases.sql | 69 | condicional/candidato |
| CREATE | FOREIGN | fk_service_event_case | (case_id) → service_cases(id) | database/026_service_cases.sql | 70 | condicional/candidato |
| CREATE | FOREIGN | fk_service_event_actor | (actor_id) → users(id) | database/026_service_cases.sql | 72 | condicional/candidato |
