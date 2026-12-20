# replacement_coverage_events

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| replacement_coverage_events | C | backend/private/replacement_warranties.php | 74 |
| replacement_coverage_events | R | backend/private/management_dashboard.php | 58 |
| replacement_coverage_events | R | backend/private/management_dashboard.php | 59 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 8 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 33 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 44 |
| replacement_coverage_events | R | backend/private/replacement_warranties.php | 47 |
| replacement_coverage_events | R | backend/private/traceability.php | 39 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /warranties/replacements](../procesos/replacement_warranties-get-warranties-replacements-20.md)

## Relaciones históricas de migraciones

- replacement_coverage_events → warranty_free_exchanges (database/033_replacement_coverage_events.sql:27)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/033_replacement_coverage_events.sql | 4 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/033_replacement_coverage_events.sql | 4 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/033_replacement_coverage_events.sql | 5 | condicional/candidato |
| CREATE | COLUMN | exchange_id | BIGINT UNSIGNED; NOT NULL | database/033_replacement_coverage_events.sql | 6 | condicional/candidato |
| CREATE | COLUMN | kind | ENUM(valores omitidos); NOT NULL | database/033_replacement_coverage_events.sql | 7 | condicional/candidato |
| CREATE | COLUMN | action | ENUM(valores omitidos); NOT NULL | database/033_replacement_coverage_events.sql | 8 | condicional/candidato |
| CREATE | COLUMN | decision | ENUM(valores omitidos); NOT NULL | database/033_replacement_coverage_events.sql | 9 | condicional/candidato |
| CREATE | COLUMN | starts_on | DATE; NULL | database/033_replacement_coverage_events.sql | 10 | condicional/candidato |
| CREATE | COLUMN | ends_on | DATE; NULL | database/033_replacement_coverage_events.sql | 11 | condicional/candidato |
| CREATE | COLUMN | terms | VARCHAR(1000); NOT NULL | database/033_replacement_coverage_events.sql | 12 | condicional/candidato |
| CREATE | COLUMN | manufacturer_name | VARCHAR(150); NULL | database/033_replacement_coverage_events.sql | 13 | condicional/candidato |
| CREATE | COLUMN | activation_status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/033_replacement_coverage_events.sql | 14 | condicional/candidato |
| CREATE | COLUMN | notified_on | DATE; NULL | database/033_replacement_coverage_events.sql | 15 | condicional/candidato |
| CREATE | COLUMN | confirmed_on | DATE; NULL | database/033_replacement_coverage_events.sql | 16 | condicional/candidato |
| CREATE | COLUMN | event_on | DATE; NOT NULL | database/033_replacement_coverage_events.sql | 17 | condicional/candidato |
| CREATE | COLUMN | note | VARCHAR(1000); NOT NULL | database/033_replacement_coverage_events.sql | 18 | condicional/candidato |
| CREATE | COLUMN | evidence_reference | VARCHAR(250); NOT NULL | database/033_replacement_coverage_events.sql | 19 | condicional/candidato |
| CREATE | COLUMN | actor_id | BIGINT UNSIGNED; NOT NULL | database/033_replacement_coverage_events.sql | 20 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/033_replacement_coverage_events.sql | 21 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/033_replacement_coverage_events.sql | 22 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/033_replacement_coverage_events.sql | 23 | condicional/candidato |
| CREATE | UNIQUE | uq_repl_cov_request | (business_id, request_id) | database/033_replacement_coverage_events.sql | 24 | condicional/candidato |
| CREATE | KEY | idx_repl_cov_latest | (business_id, exchange_id, kind, id) | database/033_replacement_coverage_events.sql | 25 | condicional/candidato |
| CREATE | FOREIGN | fk_repl_cov_exchange | (exchange_id) → warranty_free_exchanges(id) | database/033_replacement_coverage_events.sql | 26 | condicional/candidato |
