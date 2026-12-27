# service_cases

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: migraciones versionadas (declaración o referencia).

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| service_cases | C | backend/private/service_cases.php | 301 |
| service_cases | R | backend/private/advance_reversals.php | 258 |
| service_cases | R | backend/private/dashboard_operations.php | 37 |
| service_cases | R | backend/private/habitual_credit.php | 149 |
| service_cases | R | backend/private/management_dashboard.php | 53 |
| service_cases | R | backend/private/service_cases.php | 31 |
| service_cases | R | backend/private/service_cases.php | 126 |
| service_cases | R | backend/private/service_cases.php | 145 |
| service_cases | R | backend/private/service_cases.php | 193 |
| service_cases | R | backend/private/service_cases.php | 242 |
| service_cases | R | backend/private/service_cases.php | 279 |
| service_cases | R | backend/private/service_cases.php | 283 |
| service_cases | R | backend/private/service_cases.php | 293 |
| service_cases | R | backend/private/service_cases.php | 296 |
| service_cases | R | backend/private/service_cases.php | 299 |
| service_cases | R | backend/private/service_cases.php | 311 |
| service_cases | R | backend/private/traceability.php | 29 |
| service_cases | R | backend/private/traceability.php | 43 |
| service_cases | R | backend/private/traceability.php | 76 |
| service_cases | U | backend/private/service_cases.php | 207 |
| service_cases | U | backend/private/service_cases.php | 324 |

## Rutas candidatas

- [GET /reports/management-dashboard](../procesos/management_dashboard-get-reports-management-dashboard-82.md)
- [GET /reports/management-operations](../procesos/management_dashboard-get-reports-management-operations-74.md)
- [GET /service/cases](../procesos/service_cases-get-service-cases-275.md)
- [GET /service/equipment](../procesos/service_cases-get-service-equipment-255.md)
- [GET /service/repair-warranties](../procesos/service_cases-get-service-repair-warranties-248.md)
- [POST /service/cases](../procesos/service_cases-post-service-cases-286.md)
- [POST /service/free-exchanges](../procesos/service_cases-post-service-free-exchanges-177.md)
- [POST /service/replacements](../procesos/service_cases-post-service-replacements-226.md)

## Relaciones históricas de migraciones

- service_case_events → service_cases (database/026_service_cases.sql:71)
- service_cases → habitual_clients (database/026_service_cases.sql:48)
- service_cases → serial_sale_units (database/026_service_cases.sql:46)
- service_cases → serial_units (database/031_warranty_free_exchanges.sql:43)
- service_cases → service_repair_warranties (database/029_service_repair_warranties.sql:38)
- service_cases → unit_warranties (database/026_service_cases.sql:50)
- service_cases → users (database/026_service_cases.sql:52)
- service_repair_warranties → service_cases (database/029_service_repair_warranties.sql:28)
- warranty_free_exchanges → service_cases (database/031_warranty_free_exchanges.sql:35)
- warranty_replacements → service_cases (database/030_warranty_replacements.sql:29)

## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

| Operación | Tipo | Identificador | Detalle | Migración | Línea | Evidencia |
|---|---|---|---|---|---|---|
| CREATE | COLUMN | id | BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT | database/026_service_cases.sql | 27 | condicional/candidato |
| CREATE | PRIMARY | primary | (id) | database/026_service_cases.sql | 27 | condicional/candidato |
| CREATE | COLUMN | business_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 28 | condicional/candidato |
| CREATE | COLUMN | sale_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 29 | condicional/candidato |
| CREATE | COLUMN | unit_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 30 | condicional/candidato |
| CREATE | COLUMN | client_id | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 31 | condicional/candidato |
| CREATE | COLUMN | warranty_id | BIGINT UNSIGNED; NULL | database/026_service_cases.sql | 32 | condicional/candidato |
| CREATE | COLUMN | status | ENUM(valores omitidos); NOT NULL; DEFAULT declarado | database/026_service_cases.sql | 33 | condicional/candidato |
| CREATE | COLUMN | custody | ENUM(valores omitidos); NOT NULL | database/026_service_cases.sql | 34 | condicional/candidato |
| CREATE | COLUMN | problem | VARCHAR(1000); NOT NULL | database/026_service_cases.sql | 35 | condicional/candidato |
| CREATE | COLUMN | revision | INT UNSIGNED; NOT NULL; DEFAULT declarado | database/026_service_cases.sql | 36 | condicional/candidato |
| CREATE | COLUMN | created_by | BIGINT UNSIGNED; NOT NULL | database/026_service_cases.sql | 37 | condicional/candidato |
| CREATE | COLUMN | request_id | CHAR(36); NOT NULL | database/026_service_cases.sql | 38 | condicional/candidato |
| CREATE | COLUMN | payload_hash | CHAR(64); NOT NULL | database/026_service_cases.sql | 39 | condicional/candidato |
| CREATE | COLUMN | created_at | TIMESTAMP; NOT NULL; DEFAULT declarado | database/026_service_cases.sql | 40 | condicional/candidato |
| CREATE | COLUMN | closed_at | DATETIME; NULL | database/026_service_cases.sql | 41 | condicional/candidato |
| CREATE | UNIQUE | uq_service_request | (business_id, request_id) | database/026_service_cases.sql | 42 | condicional/candidato |
| CREATE | KEY | idx_service_unit | (business_id, unit_id, status) | database/026_service_cases.sql | 43 | condicional/candidato |
| CREATE | KEY | idx_service_client | (business_id, client_id, id) | database/026_service_cases.sql | 44 | condicional/candidato |
| CREATE | FOREIGN | fk_service_sold | (unit_id, sale_id) → serial_sale_units(unit_id, sale_id) | database/026_service_cases.sql | 45 | condicional/candidato |
| CREATE | FOREIGN | fk_service_client | (client_id) → habitual_clients(id) | database/026_service_cases.sql | 47 | condicional/candidato |
| CREATE | FOREIGN | fk_service_warranty | (warranty_id) → unit_warranties(id) | database/026_service_cases.sql | 49 | condicional/candidato |
| CREATE | FOREIGN | fk_service_creator | (created_by) → users(id) | database/026_service_cases.sql | 51 | condicional/candidato |
| ADD | COLUMN | prior_repair_id | BIGINT UNSIGNED; NULL | database/029_service_repair_warranties.sql | 34 | condicional/candidato |
| ADD | COLUMN | closure_outcome | ENUM(valores omitidos); NULL | database/029_service_repair_warranties.sql | 35 | condicional/candidato |
| ADD | FOREIGN | fk_service_prior_repair | (prior_repair_id) → service_repair_warranties(id) | database/029_service_repair_warranties.sql | 37 | declarado |
| ADD | COLUMN | physical_unit_id | BIGINT UNSIGNED; NULL | database/031_warranty_free_exchanges.sql | 39 | condicional/candidato |
| MODIFY | COLUMN | closure_outcome | ENUM(valores omitidos); NULL | database/031_warranty_free_exchanges.sql | 40 | declarado |
| ADD | FOREIGN | fk_service_physical_unit | (physical_unit_id) → serial_units(id) | database/031_warranty_free_exchanges.sql | 42 | declarado |
